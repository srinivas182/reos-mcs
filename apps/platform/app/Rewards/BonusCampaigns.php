<?php

declare(strict_types=1);

namespace App\Rewards;

use App\Authorization\Role;
use App\Brokerage\BrokerageStaff;
use App\Enums\OrganisationType;
use App\Mentoring\MentorDirectory;
use App\Models\Organisation;
use App\Models\PointsCampaign;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\Memberships;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Bonus campaigns a brokerage funds (A13.3a), such as double points on CE
 * in November. The extra points come from the brokerage's points account,
 * never from REOS's, and stop when the campaign's budget is spent.
 *
 * Team campaigns (B21.5, ADR 0109): a campaign can be for one team, and
 * then counts only that team's agents. A team leader runs them for their
 * own team once the designated broker gives them **Run bonus campaigns**;
 * the brokerage still funds them, so they show on its points statement.
 *
 * @phpstan-type CampaignRow array{id: string, title: string, goal: string, multiplier: int, starts_on: string, ends_on: string, budget: int, spent: int, planned_ends_on: string|null, planned_budget: int|null, active: bool, closed: bool, team: string|null}
 */
final readonly class BonusCampaigns
{
    public const MULTIPLIERS = [2, 3];

    public const MAX_DAYS = 92;

    public const DUTY = 'run_campaigns';

    public function __construct(private MentorDirectory $directory, private AuditLogger $audit, private Memberships $memberships, private BrokerageStaff $staff, private Tenancy $tenancy) {}

    /**
     * Where someone runs campaigns: their brokerage, and for a team leader
     * their team.
     *
     * @return array{0: Organisation, 1: Organisation|null}
     */
    public function place(User $user): array
    {
        $brokerage = $this->directory->brokerageOf($user, Role::Broker);

        if ($brokerage !== null) {
            return [$brokerage, null];
        }

        foreach ($this->memberships->of($user) as $membership) {
            $team = $membership->organisation;

            if ($membership->role === Role::Broker && $team->type === OrganisationType::Team && $team->parent !== null && $team->parent->type === OrganisationType::Brokerage) {
                return [$team->parent, $team];
            }
        }

        throw new NotFoundHttpException;
    }

    /** Whether this person may start and end campaigns (brokers always; team leaders with the duty). */
    public function canRun(User $user): bool
    {
        [$brokerage, $team] = $this->place($user);

        return $team === null || $this->staff->can($user, $brokerage, self::DUTY);
    }

    /**
     * The brokerage's teams a broker can aim a campaign at (none for a team leader).
     *
     * @return list<array{id: int, name: string}>
     */
    public function teams(User $user): array
    {
        [$brokerage, $team] = $this->place($user);

        if ($team !== null) {
            return [];
        }

        return array_values($brokerage->children()->where('type', OrganisationType::Team)->orderBy('name')->get(['id', 'name'])
            ->map(static fn (Organisation $t): array => ['id' => $t->id, 'name' => $t->name])->all());
    }

    public function create(User $broker, string $title, string $goal, int $multiplier, string $startsOn, string $endsOn, int $budget, ?int $teamId = null): PointsCampaign
    {
        [$brokerage, $own] = $this->place($broker);

        if ($own !== null) {
            // A team leader's campaign is always for their own team.
            $this->staff->allow($broker, $brokerage, self::DUTY);
            $team = $own;
        } else {
            $team = $teamId === null ? null : ($brokerage->children()->where('type', OrganisationType::Team)->whereKey($teamId)->first()
                ?? throw ValidationException::withMessages(['team' => __('rewards.errors.team')]));
        }
        $starts = CarbonImmutable::parse($startsOn);
        $ends = CarbonImmutable::parse($endsOn);

        if ($ends->lt($starts) || $ends->lt(CarbonImmutable::today()) || $starts->diffInDays($ends) > self::MAX_DAYS) {
            throw ValidationException::withMessages(['ends_on' => __('rewards.errors.dates')]);
        }

        if ($goal !== 'all' && ! in_array($goal, PointRates::GOALS, true)) {
            throw ValidationException::withMessages(['goal' => __('rewards.errors.goal')]);
        }

        // Not a second campaign on the same goal and people at the same time (S23.8, B226).
        $clash = $this->tenancy->run($brokerage->id, static fn (): ?PointsCampaign => PointsCampaign::query()->where('organisation_id', $brokerage->id)
            ->where('team_id', $team?->id)->whereIn('goal', $goal === 'all' ? array_merge(['all'], PointRates::GOALS) : [$goal, 'all'])
            ->whereDate('starts_on', '<=', $ends->toDateString())->whereDate('ends_on', '>=', $starts->toDateString())->first());

        if ($clash !== null) {
            throw ValidationException::withMessages(['goal' => __('rewards.errors.overlap', ['title' => $clash->title])]);
        }

        // Campaigns are the brokerage's rows, also when a team leader (signed in to the team) starts one.
        return $this->tenancy->run($brokerage->id, function () use ($brokerage, $team, $broker, $title, $goal, $multiplier, $starts, $ends, $budget): PointsCampaign {
            $campaign = PointsCampaign::query()->create([
                'uuid' => (string) Str::uuid7(), 'organisation_id' => $brokerage->id, 'team_id' => $team?->id, 'title' => mb_substr(trim($title), 0, 120), 'goal' => $goal,
                'multiplier' => in_array($multiplier, self::MULTIPLIERS, true) ? $multiplier : 2, 'starts_on' => $starts->toDateString(), 'ends_on' => $ends->toDateString(),
                'budget' => max(1, $budget), 'created_by' => $broker->id,
            ]);
            $this->audit->record('points_campaign.created', 'points_campaign', $campaign->uuid, ['title' => $campaign->title, 'team' => $team?->name, 'goal' => $goal, 'multiplier' => $campaign->multiplier, 'budget' => $campaign->budget, 'starts_on' => $campaign->starts_on->toDateString(), 'ends_on' => $campaign->ends_on->toDateString()], $broker, $brokerage->id);

            return $campaign;
        });
    }

    /** Ends a campaign now: no more bonus points (the budget closes at what was spent). */
    public function end(User $broker, string $uuid): void
    {
        [$brokerage, $team] = $this->place($broker);

        if ($team !== null) {
            $this->staff->allow($broker, $brokerage, self::DUTY);
        }

        $this->tenancy->run($brokerage->id, function () use ($brokerage, $team, $uuid, $broker): void {
            $campaign = PointsCampaign::query()->where('organisation_id', $brokerage->id)->where('uuid', $uuid)
                ->when($team !== null, static fn ($q) => $q->where('team_id', $team?->id))->firstOrFail();
            $today = CarbonImmutable::today();

            if ($campaign->ends_on->gte($today) && $campaign->spent < $campaign->budget) {
                $before = ['ends_on' => $campaign->ends_on->toDateString(), 'budget' => $campaign->budget];
                $campaign->forceFill([
                    'planned_ends_on' => $campaign->ends_on, 'planned_budget' => $campaign->budget,
                    // Not started yet: called off, so it ends the day before it would have begun (S23.5 B086).
                    'ends_on' => $campaign->starts_on->gt($today) ? $campaign->starts_on->subDay() : $today, 'budget' => $campaign->spent,
                ])->save();
                $this->audit->record('points_campaign.ended', 'points_campaign', $campaign->uuid, ['before' => $before, 'after' => ['ends_on' => $campaign->ends_on->toDateString(), 'budget' => $campaign->budget]], $broker, $brokerage->id);
            }
        });
    }

    /**
     * The brokerage's recent campaigns, or one team's.
     *
     * @return list<CampaignRow>
     */
    public function list(Organisation $brokerage, ?Organisation $team = null): array
    {
        $today = CarbonImmutable::today();

        return $this->tenancy->run($brokerage->id, static fn (): array => array_values(PointsCampaign::query()->where('organisation_id', $brokerage->id)->whereDate('ends_on', '>=', $today->subDays(90)->toDateString())
            ->when($team !== null, static fn ($q) => $q->where('team_id', $team?->id))->with('team')->orderByDesc('starts_on')->get()
            ->map(static fn (PointsCampaign $c): array => [
                'id' => $c->uuid, 'title' => $c->title, 'goal' => $c->goal, 'multiplier' => $c->multiplier,
                'starts_on' => $c->starts_on->toDateString(), 'ends_on' => $c->ends_on->toDateString(), 'budget' => $c->budget, 'spent' => $c->spent,
                // Ended early (S23.4, B060): what was planned, for the card.
                'planned_ends_on' => $c->planned_ends_on?->toDateString(), 'planned_budget' => $c->planned_budget,
                'active' => $c->starts_on->lte($today) && $c->ends_on->gte($today) && $c->spent < $c->budget,
                // Ended, or its budget is used up.
                'closed' => $c->ends_on->lt($today) || $c->spent >= $c->budget,
                'team' => $c->team?->name,
            ])->all()));
    }
}
