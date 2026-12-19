<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Agents\AgentModes;
use App\Agents\AgentToday;
use App\Associations\AssociationMembers;
use App\Authorization\Role;
use App\Brokerage\BrokerageSetup;
use App\Brokerage\BrokerBriefs;
use App\Content\Approvals\CourseApprovals;
use App\Content\Builder\InstructorDashboard;
use App\Enums\OrganisationType;
use App\Mentoring\MentorWorkspace;
use App\Models\AssociationEvent;
use App\Models\DealShare;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\User;
use App\Monitoring\PlatformOverview;
use App\Practice\CandidateToday;
use App\ProviderNetwork\ProviderResults;
use App\Services\Authorization\ActiveRole;
use App\Services\Calendar\CalendarView;
use App\Services\StateRules\CeRequirements;
use App\Services\States\PersonStates;
use App\Support\PersonTimezone;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Each role's dashboard (web journey screens 4, 12, 24, 30, 42, 49, 54, 58).
 * Agents (screen 12) see today's calendar (B4.1) and their CE hours (A5.2);
 * school admins (screen 49) their course approvals (A7.1); instructors
 * (screen 42) their teaching summary (A7.2); the other cards
 * arrive in their roles' sprints.
 */
final class DashboardController extends Controller
{
    public function __invoke(Request $request, #[CurrentUser] User $user, ActiveRole $roles, CalendarView $calendar, PersonStates $states, CeRequirements $requirements, PlatformOverview $overview, CourseApprovals $approvals, InstructorDashboard $teaching, CandidateToday $study): Response
    {
        // The REOS super admin's home is the platform overview (screen 58, A6.1).
        if ($roles->for($user)?->role === Role::SuperAdmin) {
            $range = $request->validate(['range' => ['nullable', 'in:24h,30d']])['range'] ?? '24h';

            return Inertia::render('admin/overview', ['overview' => $overview->summary(is_string($range) ? $range : '24h')]);
        }

        $membership = $roles->for($user);
        $agent = $membership?->role === Role::Agent;
        $atSchool = $membership !== null && $membership->organisation->type === OrganisationType::School;
        $school = $atSchool && $membership->role === Role::SchoolAdmin ? $membership->organisation : null;
        $teaches = $atSchool && $membership->role === Role::Instructor ? $membership->organisation : null;
        [$from, $to] = PersonTimezone::today($request);

        return Inertia::render('dashboard', [
            /** Today, in the person's time zone (agents only). */
            'today' => $agent ? [...$calendar->window($user, $from, $to), 'date' => $from->toDateString(), 'timezone' => $from->tzName] : null,
            /** CE hours for the licence in the state in use (A5.2, the dashboard's CE tile). */
            'ce' => $agent ? $this->ce($user, $states, $requirements) : null,
            // The agent's mode, or "Pick your goal", and any suggested switch (A11.1a).
            'mode' => $agent ? app(AgentModes::class)->show($user) : null,
            // Today as one ranked list, the mode's stats and day one (A11.1b).
            'agentToday' => $agent ? app(AgentToday::class)->for($user, $from, $to) : null,
            /** Course approvals in force and what needs attention (school admins, screen 49, A7.1). */
            'approvals' => $school === null ? null : $approvals->summary($school),
            /** Readiness, streak, exam date, Continue and today's plan (candidates, screen 4, A8.3). */
            'study' => $membership?->role === Role::Candidate ? $study->for($user) : null,
            /** Reviews, sessions, pass rate, today and the most-missed topics (instructors, screen 42, A7.2). */
            'teaching' => $teaches === null ? null : $teaching->for($user, $teaches, CarbonImmutable::now($from->tz)),
            /** The brokerage's setup checklist (brokers, broker journey screens 1–6, A15.1a). */
            /** The broker's morning brief: who needs help, deals at risk, approvals, CE due, closings (A16.3). */
            'brokerBrief' => app(BrokerBriefs::class)->shows($user) ? app(BrokerBriefs::class)->for($user) : null,
            'brokerSetup' => $membership !== null && BrokerageSetup::shows($user, $membership->organisation, $membership->role) ? app(BrokerageSetup::class)->for($membership->organisation) : null,
            /** Mentees who need the mentor (mentor journey M-2; S23.12, B258). */
            'mentorNeeds' => $membership?->role === Role::Mentor ? $this->mentorNeeds($user) : null,
            /** Requests waiting, connections and shared files (providers, guide 07 Today; S23.13, B297). */
            'providerToday' => $membership?->role === Role::Provider ? $this->providerToday($user) : null,
            /** Members, CE behind and coming events (association admins, guide 08 D1.2; S23.13, B306). */
            'associationToday' => $membership?->role === Role::AssociationAdmin ? $this->associationToday($membership->organisation) : null,
        ]);
    }

    /** @return array{waiting: int, connections: int, files: int}|null */
    private function providerToday(User $user): ?array
    {
        try {
            $totals = app(ProviderResults::class)->for($user)['totals'];
        } catch (Throwable) {
            return null;
        }

        return [
            'waiting' => $totals['waiting'],
            'connections' => $totals['connections'],
            'files' => DealShare::query()->where('coordinator_id', $user->id)->where('status', 'active')->count(),
        ];
    }

    /** @return array{active: int, behind: int, events: int}|null */
    private function associationToday(Organisation $association): ?array
    {
        try {
            $members = app(AssociationMembers::class);
            $ce = $members->ce($association)['counts'];

            return [
                'active' => $members->board($association)['counts']['active'],
                'behind' => $ce['behind'] + $ce['overdue'],
                'events' => AssociationEvent::query()->where('organisation_id', $association->id)->where('starts_at', '>=', now())->where('status', 'scheduled')->count(),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /** @return list<array{id: int, name: string, signal: string}>|null */
    private function mentorNeeds(User $user): ?array
    {
        try {
            return array_map(static fn (array $m): array => ['id' => $m['id'], 'name' => $m['name'], 'signal' => $m['signal']], array_slice(app(MentorWorkspace::class)->today($user)['needs'], 0, 3));
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array<string, mixed>|null */
    private function ce(User $user, PersonStates $states, CeRequirements $requirements): ?array
    {
        $licence = Licence::query()->where('user_id', $user->id)->where('state_code', $states->current($user))->first();

        if ($licence === null || ! $licence->status->counts()) {
            return null;
        }

        $ce = $requirements->for($licence);

        return $ce === null ? null : [...$ce, 'state_name' => $licence->state->name];
    }
}
