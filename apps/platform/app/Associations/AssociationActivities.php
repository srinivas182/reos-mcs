<?php

declare(strict_types=1);

namespace App\Associations;

use App\Billing\Ledger\SponsorPools;
use App\Models\AssociationEvent;
use App\Models\AssociationEventRegistration;
use App\Models\AssociationMember;
use App\Models\AssociationProgram;
use App\Models\AssociationProgramEnrolment;
use App\Models\CeCompletion;
use App\Models\Organisation;
use App\Models\SponsorCode;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Association events, programs, sponsorships and reports (A18.1b, ADR 0089;
 * association journey: Events, Programs, Reports).
 *
 * - **Events** online or in person, with a capacity. An event counts for
 *   CE only with an approved course number and its hours. When the
 *   association saves attendance, each attendee gets the CE completion in
 *   their CE wallet (source `association_event`); untick, and it's removed.
 * - **Programs** (a new-agent program, a leadership academy) that members
 *   enrol in; the association marks them completed.
 * - **Sponsorships:** the association's sponsor pools and codes (B5.3),
 *   funding candidates' AI help and seats.
 * - Only active members linked to their record (A18.1a) register and enrol.
 * - **Reports:** members and sign-in, CE across members, events, programs
 *   and sponsorships.
 *
 * @phpstan-type EventRow array{id: string, title: string, about: string|null, format: string, starts_at: string, minutes: int, place: string|null, join_url: string|null, capacity: int|null, ce: array{course_number: string, hours: float, course_code: string|null}|null, status: string, going: int, attended: int, mine: string|null}
 * @phpstan-type ProgramRow array{id: string, title: string, about: string|null, audience: string, starts_on: string|null, ends_on: string|null, capacity: int|null, status: string, enrolled: int, completed: int, mine: string|null}
 */
final readonly class AssociationActivities
{
    public function __construct(private AssociationMembers $members, private SponsorPools $pools, private Tenancy $tenancy, private AuditLogger $audit) {}

    /**
     * Events for the association (admin): upcoming and the last 90 days.
     *
     * @return list<EventRow>
     */
    public function events(Organisation $association): array
    {
        return $this->platform(fn (): array => array_values(AssociationEvent::query()->where('organisation_id', $association->id)->where('starts_at', '>=', now()->subDays(90))->orderBy('starts_at')->get()
            ->map(fn (AssociationEvent $e): array => $this->eventRow($e, null))->all()));
    }

    /**
     * @param  array{title: string, about: string|null, format: string, starts_at: CarbonImmutable, minutes: int, place: string|null, join_url: string|null, capacity: int|null, ce_course_number: string|null, ce_hours: float|null, ce_course_code: string|null}  $values
     */
    public function schedule(Organisation $association, User $actor, array $values): AssociationEvent
    {
        if (($values['ce_course_number'] === null) !== ($values['ce_hours'] === null)) {
            throw ValidationException::withMessages(['ce_hours' => __('associations.errors.ceBoth')]);
        }

        $event = $this->platform(static fn () => AssociationEvent::query()->create([...$values, 'uuid' => (string) Str::uuid7(), 'organisation_id' => $association->id, 'status' => 'scheduled', 'created_by' => $actor->id]));
        $this->record('association.event_scheduled', $association, ['event' => $event->uuid, 'ce' => $event->forCe()], $actor);

        return $event;
    }

    public function cancel(Organisation $association, User $actor, string $uuid): void
    {
        $event = $this->event($association, $uuid);
        $this->platform(static fn () => $event->forceFill(['status' => 'cancelled'])->save());
        $this->record('association.event_cancelled', $association, ['event' => $event->uuid], $actor);
    }

    /** @return list<array{id: int, name: string, attended: bool}> */
    public function roster(Organisation $association, string $uuid): array
    {
        $event = $this->event($association, $uuid);

        return $this->platform(static fn (): array => array_values(AssociationEventRegistration::query()->where('association_event_id', $event->id)->where('status', 'going')->with('user')->get()
            ->sortBy('user.name')->map(static fn (AssociationEventRegistration $r): array => ['id' => $r->user_id, 'name' => (string) $r->user->name, 'attended' => $r->attended_at !== null])->values()->all()));
    }

    /**
     * Who came. Each attendee of a CE event gets the completion; someone unticked loses it.
     *
     * @param  list<int>  $userIds
     * @return array{attended: int, ce_issued: int}
     */
    public function attendance(Organisation $association, User $actor, string $uuid, array $userIds): array
    {
        $event = $this->event($association, $uuid);

        if ($event->status === 'cancelled' || $event->starts_at->isFuture()) {
            throw ValidationException::withMessages(['event' => __('associations.errors.notYet')]);
        }

        $issued = 0;
        $this->platform(function () use ($event, $association, $userIds, &$issued): void {
            DB::transaction(function () use ($event, $association, $userIds, &$issued): void {
                foreach (AssociationEventRegistration::query()->where('association_event_id', $event->id)->where('status', 'going')->lockForUpdate()->get() as $r) {
                    $came = in_array($r->user_id, $userIds, true);

                    if ($came && $r->attended_at === null) {
                        $completion = $event->forCe() ? CeCompletion::query()->create([
                            'user_id' => $r->user_id, 'state_code' => 'TX', 'title' => $event->title, 'course_code' => $event->ce_course_code,
                            'hours' => $event->ce_hours, 'provider' => $association->name.' ('.$event->ce_course_number.')', 'source' => 'association_event',
                            'completed_on' => $event->starts_at->toDateString(),
                        ]) : null;
                        $r->forceFill(['attended_at' => now(), 'ce_completion_id' => $completion?->id])->save();
                        $issued += $completion === null ? 0 : 1;
                    } elseif (! $came && $r->attended_at !== null) {
                        if ($r->ce_completion_id !== null) {
                            CeCompletion::query()->whereKey($r->ce_completion_id)->delete();
                        }

                        $r->forceFill(['attended_at' => null, 'ce_completion_id' => null])->save();
                    }
                }

                $event->forceFill(['status' => 'done'])->save();
            });
        });
        $attended = $this->platform(static fn () => AssociationEventRegistration::query()->where('association_event_id', $event->id)->whereNotNull('attended_at')->count());
        $this->record('association.event_attendance', $association, ['event' => $event->uuid, 'attended' => $attended, 'ce_issued' => $issued], $actor);

        return ['attended' => $attended, 'ce_issued' => $issued];
    }

    /** @return list<ProgramRow> */
    public function programs(Organisation $association): array
    {
        return $this->platform(fn (): array => array_values(AssociationProgram::query()->where('organisation_id', $association->id)->orderByDesc('status')->orderBy('title')->get()
            ->map(fn (AssociationProgram $p): array => $this->programRow($p, null))->all()));
    }

    /**
     * @param  array{title: string, about: string|null, audience: string, starts_on: string|null, ends_on: string|null, capacity: int|null}  $values
     */
    public function createProgram(Organisation $association, User $actor, array $values): AssociationProgram
    {
        $program = $this->platform(static fn () => AssociationProgram::query()->create([...$values, 'uuid' => (string) Str::uuid7(), 'organisation_id' => $association->id, 'status' => 'open', 'created_by' => $actor->id]));
        $this->record('association.program_created', $association, ['program' => $program->uuid], $actor);

        return $program;
    }

    public function setProgramStatus(Organisation $association, User $actor, string $uuid, string $status): void
    {
        $program = $this->program($association, $uuid);
        $this->platform(static fn () => $program->forceFill(['status' => $status])->save());
        $this->record('association.program_status', $association, ['program' => $program->uuid, 'status' => $status], $actor);
    }

    /** @return list<array{id: int, name: string, status: string}> */
    public function enrolments(Organisation $association, string $uuid): array
    {
        $program = $this->program($association, $uuid);

        return $this->platform(static fn (): array => array_values(AssociationProgramEnrolment::query()->where('association_program_id', $program->id)->where('status', '!=', 'left')->with('user')->get()
            ->sortBy('user.name')->map(static fn (AssociationProgramEnrolment $e): array => ['id' => $e->user_id, 'name' => (string) $e->user->name, 'status' => $e->status])->values()->all()));
    }

    public function complete(Organisation $association, User $actor, string $uuid, int $userId, bool $completed): void
    {
        $program = $this->program($association, $uuid);
        $done = $this->platform(static fn () => AssociationProgramEnrolment::query()->where('association_program_id', $program->id)->where('user_id', $userId)->where('status', '!=', 'left')
            ->update(['status' => $completed ? 'completed' : 'enrolled', 'completed_at' => $completed ? now() : null, 'updated_at' => now()]));

        if ($done === 0) {
            throw new NotFoundHttpException;
        }

        $this->record('association.program_completed', $association, ['program' => $program->uuid, 'user_id' => $userId, 'completed' => $completed], $actor);
    }

    /**
     * The association's sponsor pools and codes (B5.3).
     *
     * @return array{credits: int, seats: int, funded: bool, codes: list<array{code: string, state_code: string, seats: int, used: int, active: bool, expires_at: string|null}>}
     */
    public function sponsorships(Organisation $association): array
    {
        $codes = $this->platform(static fn () => SponsorCode::query()->where('sponsor_organisation_id', $association->id)->orderByDesc('id')->get());

        return [...$this->pools->balances($association), 'codes' => array_values($codes->map(static fn (SponsorCode $c): array => [
            'code' => $c->code, 'state_code' => $c->state_code, 'seats' => $c->seats, 'used' => $c->used, 'active' => $c->active, 'expires_at' => $c->expires_at?->toIso8601String(),
        ])->all())];
    }

    /**
     * Reports (association journey).
     *
     * @return array{members: array{active: int, linked: int, sign_in_rate: int}, ce: array{done: int, on_track: int, behind: int, overdue: int, no_licence: int, not_linked: int}, events: array{held: int, going: int, attended: int, ce_hours: float}, programs: array{open: int, enrolled: int, completed: int}, sponsorships: array{credits: int, seats: int, codes_used: int}}
     */
    public function reports(Organisation $association): array
    {
        $board = $this->members->board($association);
        $ce = $this->members->ce($association)['counts'];

        return $this->platform(function () use ($association, $board, $ce): array {
            $events = AssociationEvent::query()->where('organisation_id', $association->id)->where('status', 'done')->pluck('id');
            $attended = AssociationEventRegistration::query()->whereIn('association_event_id', $events)->whereNotNull('attended_at');
            $hours = CeCompletion::query()->whereIn('id', (clone $attended)->whereNotNull('ce_completion_id')->pluck('ce_completion_id'))->sum('hours');
            $programs = AssociationProgram::query()->where('organisation_id', $association->id)->pluck('id');
            $sponsor = $this->sponsorships($association);
            $active = $board['counts']['active'];

            return [
                'members' => ['active' => $active, 'linked' => $board['counts']['linked'], 'sign_in_rate' => $active === 0 ? 0 : (int) round(100 * $board['counts']['linked'] / $active)],
                'ce' => $ce,
                'events' => [
                    'held' => $events->count(), 'going' => AssociationEventRegistration::query()->whereIn('association_event_id', $events)->where('status', 'going')->count(),
                    'attended' => $attended->count(), 'ce_hours' => round((float) $hours, 1),
                ],
                'programs' => [
                    'open' => AssociationProgram::query()->where('organisation_id', $association->id)->where('status', 'open')->count(),
                    'enrolled' => AssociationProgramEnrolment::query()->whereIn('association_program_id', $programs)->where('status', '!=', 'left')->count(),
                    'completed' => AssociationProgramEnrolment::query()->whereIn('association_program_id', $programs)->where('status', 'completed')->count(),
                ],
                'sponsorships' => ['credits' => $sponsor['credits'], 'seats' => $sponsor['seats'], 'codes_used' => array_sum(array_column($sponsor['codes'], 'used'))],
            ];
        });
    }

    /**
     * The member's associations: upcoming events and open programs, with theirs (member web and phone).
     *
     * @return list<array{id: int, name: string, nrds_id: string, events: list<EventRow>, programs: list<ProgramRow>}>
     */
    public function mine(User $user): array
    {
        $records = $this->platform(static fn () => AssociationMember::query()->where('user_id', $user->id)->where('status', 'active')->get());
        $out = [];

        foreach ($records as $record) {
            $association = $this->platform(static fn () => Organisation::query()->find($record->organisation_id));

            if (! $association instanceof Organisation) {
                continue;
            }

            $out[] = [
                'id' => $association->id, 'name' => $association->name, 'nrds_id' => $record->nrds_id,
                'events' => $this->platform(fn (): array => array_values(AssociationEvent::query()->where('organisation_id', $association->id)->where('status', '!=', 'cancelled')->where('starts_at', '>=', now()->subDays(1))->orderBy('starts_at')->limit(30)->get()
                    ->map(fn (AssociationEvent $e): array => $this->eventRow($e, $user))->all())),
                'programs' => $this->platform(fn (): array => array_values(AssociationProgram::query()->where('organisation_id', $association->id)->where('status', 'open')->orderBy('title')->get()
                    ->map(fn (AssociationProgram $p): array => $this->programRow($p, $user))->all())),
            ];
        }

        return $out;
    }

    public function register(User $user, string $uuid, bool $going): void
    {
        $event = $this->platform(static fn () => AssociationEvent::query()->where('uuid', $uuid)->first()) ?? throw new NotFoundHttpException;
        $this->memberOf($event->organisation_id, $user);

        if ($going && ($event->status !== 'scheduled' || $event->starts_at->isPast())) {
            throw ValidationException::withMessages(['event' => __('associations.errors.closed')]);
        }

        $this->platform(static function () use ($event, $user, $going): void {
            DB::transaction(static function () use ($event, $user, $going): void {
                // One registration at a time per event, so seats can't be oversold.
                AssociationEvent::query()->whereKey($event->id)->lockForUpdate()->first();
                $r = AssociationEventRegistration::query()->firstOrNew(['association_event_id' => $event->id, 'user_id' => $user->id]);

                if ($going && $r->status !== 'going') {
                    $taken = AssociationEventRegistration::query()->where('association_event_id', $event->id)->where('status', 'going')->count();

                    if ($event->capacity !== null && $taken >= $event->capacity) {
                        throw ValidationException::withMessages(['event' => __('associations.errors.full')]);
                    }
                }

                if ($r->exists || $going) {
                    $r->forceFill(['organisation_id' => $event->organisation_id, 'status' => $going ? 'going' : 'cancelled'])->save();
                }
            });
        });
    }

    public function enrol(User $user, string $uuid, bool $enrol): void
    {
        $program = $this->platform(static fn () => AssociationProgram::query()->where('uuid', $uuid)->first()) ?? throw new NotFoundHttpException;
        $this->memberOf($program->organisation_id, $user);

        if ($enrol && $program->status !== 'open') {
            throw ValidationException::withMessages(['program' => __('associations.errors.programClosed')]);
        }

        $this->platform(static function () use ($program, $user, $enrol): void {
            DB::transaction(static function () use ($program, $user, $enrol): void {
                AssociationProgram::query()->whereKey($program->id)->lockForUpdate()->first();
                $e = AssociationProgramEnrolment::query()->firstOrNew(['association_program_id' => $program->id, 'user_id' => $user->id]);

                if ($enrol && ($e->status ?? 'left') === 'left') {
                    $taken = AssociationProgramEnrolment::query()->where('association_program_id', $program->id)->where('status', '!=', 'left')->count();

                    if ($program->capacity !== null && $taken >= $program->capacity) {
                        throw ValidationException::withMessages(['program' => __('associations.errors.full')]);
                    }

                    $e->forceFill(['organisation_id' => $program->organisation_id, 'status' => 'enrolled', 'completed_at' => null])->save();
                } elseif (! $enrol && $e->exists && $e->status !== 'completed') {
                    $e->forceFill(['status' => 'left'])->save();
                }
            });
        });
    }

    /** @return EventRow */
    private function eventRow(AssociationEvent $e, ?User $user): array
    {
        $going = AssociationEventRegistration::query()->where('association_event_id', $e->id)->where('status', 'going');
        $mine = $user === null ? null : AssociationEventRegistration::query()->where('association_event_id', $e->id)->where('user_id', $user->id)->value('status');

        return [
            'id' => $e->uuid, 'title' => $e->title, 'about' => $e->about, 'format' => $e->format, 'starts_at' => $e->starts_at->toIso8601String(), 'minutes' => $e->minutes,
            'place' => $e->place, 'join_url' => $user === null || $mine === 'going' ? $e->join_url : null, 'capacity' => $e->capacity,
            'ce' => $e->forCe() ? ['course_number' => (string) $e->ce_course_number, 'hours' => (float) $e->ce_hours, 'course_code' => $e->ce_course_code] : null,
            'status' => $e->status, 'going' => (clone $going)->count(), 'attended' => (clone $going)->whereNotNull('attended_at')->count(), 'mine' => is_string($mine) ? $mine : null,
        ];
    }

    /** @return ProgramRow */
    private function programRow(AssociationProgram $p, ?User $user): array
    {
        $base = AssociationProgramEnrolment::query()->where('association_program_id', $p->id);
        $mine = $user === null ? null : (clone $base)->where('user_id', $user->id)->value('status');

        return [
            'id' => $p->uuid, 'title' => $p->title, 'about' => $p->about, 'audience' => $p->audience, 'starts_on' => $p->starts_on?->toDateString(), 'ends_on' => $p->ends_on?->toDateString(),
            'capacity' => $p->capacity, 'status' => $p->status, 'enrolled' => (clone $base)->where('status', '!=', 'left')->count(), 'completed' => (clone $base)->where('status', 'completed')->count(),
            'mine' => is_string($mine) && $mine !== 'left' ? $mine : null,
        ];
    }

    private function memberOf(int $associationId, User $user): void
    {
        $ok = $this->platform(static fn () => AssociationMember::query()->where('organisation_id', $associationId)->where('user_id', $user->id)->where('status', 'active')->exists());

        if (! $ok) {
            throw new NotFoundHttpException;
        }
    }

    private function event(Organisation $association, string $uuid): AssociationEvent
    {
        return $this->platform(static fn () => AssociationEvent::query()->where('organisation_id', $association->id)->where('uuid', $uuid)->first()) ?? throw new NotFoundHttpException;
    }

    private function program(Organisation $association, string $uuid): AssociationProgram
    {
        return $this->platform(static fn () => AssociationProgram::query()->where('organisation_id', $association->id)->where('uuid', $uuid)->first()) ?? throw new NotFoundHttpException;
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $work
     * @return T
     */
    private function platform(\Closure $work): mixed
    {
        return $this->tenancy->asPlatform($work);
    }

    /** @param array<string, mixed> $properties */
    private function record(string $action, Organisation $association, array $properties, ?User $actor): void
    {
        $this->platform(fn () => $this->audit->record($action, 'organisation', (string) $association->id, $properties, $actor, $association->id));
    }
}
