<?php

declare(strict_types=1);

namespace App\Associations;

use App\Authorization\Role;
use App\Connections\ConnectorRegistry;
use App\Enums\LicenceStatus;
use App\Enums\OrganisationType;
use App\Integrations\IntegrationMode;
use App\Models\AssociationMember;
use App\Models\AssociationMemberSync;
use App\Models\CeCompletion;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\CeNudge;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\Memberships;
use App\Services\StateRules\CeRequirements;
use App\Sso\SsoClaims;
use App\Sso\SsoProblem;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Association members (A18.1a, ADR 0088; association screens: Members and
 * Member CE).
 *
 * - **Sync:** the membership system's records (NRDS), nightly, from the
 *   simulator, a CSV export or (once connected) the association's API.
 *   Records missing from a full feed are dropped.
 * - **Linking:** a record links to a REOS account by the NRDS number the
 *   association's sign-in sends, then by verified email. Never by name.
 * - **Sign-in:** members sign in with association credentials. A suspended
 *   or dropped record can't sign in through the association.
 * - **Member CE:** every linked member's CE against their Texas licence
 *   (on track, behind, overdue, done), with a nudge to the ones behind.
 *
 * @phpstan-type MemberRow array{id: int, nrds_id: string, name: string, email: string|null, member_type: string, status: string, local_association: string|null, office_name: string|null, linked: bool, synced_at: string}
 * @phpstan-type CeRow array{id: int, nrds_id: string, name: string, office_name: string|null, ce: string, hours_done: float, hours_required: float, due_on: string|null, days_left: int|null, nudged_at: string|null}
 */
final readonly class AssociationMembers
{
    public const INTEGRATION = 'texas-realtors-membership';

    public const NUDGE_DAYS = 7;

    public function __construct(private ConnectorRegistry $registry, private Tenancy $tenancy, private CeRequirements $requirements, private AuditLogger $audit, private Memberships $memberships) {}

    /** The association the admin runs (404 for anyone else). */
    public function associationOf(User $admin): Organisation
    {
        foreach ($this->memberships->of($admin) as $m) {
            if ($m->role === Role::AssociationAdmin && $m->organisation->type === OrganisationType::Association) {
                return $m->organisation;
            }
        }

        throw new NotFoundHttpException;
    }

    /** The nightly sync, or Sync now: from the simulator until the association's API is connected. */
    public function sync(Organisation $association, ?User $actor = null, ?MembershipFeed $feed = null): AssociationMemberSync
    {
        $this->association($association);
        $feed ??= $this->feed();
        $run = $this->platform(static fn () => AssociationMemberSync::query()->create(['organisation_id' => $association->id, 'source' => $feed->source(), 'status' => 'done', 'run_by' => $actor?->id, 'started_at' => now()]));

        try {
            $counts = $this->platform(fn (): array => DB::transaction(fn (): array => $this->apply($association, $feed)));
            $this->platform(static fn () => $run->forceFill([...$counts, 'finished_at' => now()])->save());
            $this->record('association.members_synced', $association, [...$counts, 'source' => $feed->source()], $actor);
        } catch (Throwable $e) {
            $this->platform(static fn () => $run->forceFill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'finished_at' => now()])->save());

            throw $e;
        }

        return $run;
    }

    /**
     * What a sync from this feed would do, without keeping any of it (B20.2b):
     * the same counts as sync(), from the same code, rolled back. A full
     * export drops everyone missing from it, so an import shows this first.
     *
     * @return array{added: int, updated: int, dropped: int, linked: int, total: int}
     */
    public function preview(Organisation $association, MembershipFeed $feed): array
    {
        $this->association($association);

        return $this->platform(function () use ($association, $feed): array {
            DB::beginTransaction();

            try {
                return [...$this->apply($association, $feed), 'total' => AssociationMember::query()->where('organisation_id', $association->id)->where('status', 'active')->count()];
            } finally {
                DB::rollBack();
            }
        });
    }

    /** Every association's nightly sync. Returns how many ran. */
    public function syncAll(): int
    {
        if ($this->registry->mode(self::INTEGRATION) === IntegrationMode::Off) {
            return 0;
        }

        $ran = 0;

        foreach ($this->platform(static fn () => Organisation::query()->where('type', OrganisationType::Association)->get()) as $association) {
            try {
                $this->sync($association);
                $ran++;
            } catch (Throwable) {
                // Kept on the sync record; the next night tries again.
            }
        }

        return $ran;
    }

    /**
     * Before an association sign-in: the record the claims match, if any.
     * A suspended or dropped member can't sign in through the association.
     */
    public function checkSignIn(Organisation $association, SsoClaims $claims): ?AssociationMember
    {
        $record = $this->match($association, $claims->memberId, $claims->email);

        if ($record !== null && $record->status !== 'active') {
            throw new SsoProblem('sso.errors.notMember', 'Member record is '.$record->status);
        }

        return $record;
    }

    /** After the sign-in: the account is linked to its record. */
    public function linkOnSignIn(Organisation $association, ?AssociationMember $record, User $user): void
    {
        if ($record === null || $record->user_id === $user->id) {
            return;
        }

        $this->platform(static fn () => $record->forceFill(['user_id' => $user->id, 'linked_at' => now()])->save());
        $this->record('association.member_linked', $association, ['nrds_id' => $record->nrds_id, 'user_id' => $user->id, 'by' => 'sign_in'], $user);
    }

    /** The person's active member record in any association (the CE wallet shows it as connected). */
    public function recordOf(User $user): ?AssociationMember
    {
        return $this->platform(static fn () => AssociationMember::query()->where('user_id', $user->id)->where('status', 'active')->orderBy('id')->first());
    }

    /**
     * Members (association screen): counts, the last sync, and a page of records.
     *
     * @return array{counts: array{active: int, suspended: int, dropped: int, linked: int, unlinked: int}, last_sync: array{source: string, status: string, added: int, updated: int, dropped: int, linked: int, error: string|null, at: string}|null, members: list<MemberRow>, total: int, mode: string}
     */
    public function board(Organisation $association, ?string $search = null, ?string $status = null, int $page = 1): array
    {
        $this->association($association);

        return $this->platform(function () use ($association, $search, $status, $page): array {
            $base = AssociationMember::query()->where('organisation_id', $association->id);
            $query = (clone $base)->when($status !== null, static fn ($q) => $q->where('status', $status))
                ->when($search !== null && $search !== '', static function ($q) use ($search): void {
                    $like = '%'.mb_strtolower((string) $search).'%';
                    $q->where(static fn ($w) => $w->whereRaw("lower(first_name || ' ' || last_name) like ?", [$like])->orWhereRaw('lower(email) like ?', [$like])->orWhere('nrds_id', $search));
                });
            $sync = AssociationMemberSync::query()->where('organisation_id', $association->id)->latest('id')->first();
            $rows = [];

            foreach ((clone $query)->orderBy('last_name')->orderBy('first_name')->forPage(max(1, $page), 50)->get() as $m) {
                $rows[] = [
                    'id' => $m->id, 'nrds_id' => $m->nrds_id, 'name' => $m->name(), 'email' => $m->email, 'member_type' => $m->member_type, 'status' => $m->status,
                    'local_association' => $m->local_association, 'office_name' => $m->office_name, 'linked' => $m->user_id !== null, 'synced_at' => $m->synced_at->toIso8601String(),
                ];
            }

            return [
                'counts' => [
                    'active' => (clone $base)->where('status', 'active')->count(), 'suspended' => (clone $base)->where('status', 'suspended')->count(),
                    'dropped' => (clone $base)->where('status', 'dropped')->count(), 'linked' => (clone $base)->where('status', 'active')->whereNotNull('user_id')->count(),
                    'unlinked' => (clone $base)->where('status', 'active')->whereNull('user_id')->count(),
                ],
                'last_sync' => $sync === null ? null : [
                    'source' => $sync->source, 'status' => $sync->status, 'added' => $sync->added, 'updated' => $sync->updated, 'dropped' => $sync->dropped, 'linked' => $sync->linked,
                    'error' => $sync->error, 'at' => ($sync->finished_at ?? $sync->started_at)->toIso8601String(),
                ],
                'members' => $rows, 'total' => $query->count(), 'mode' => $this->registry->mode(self::INTEGRATION)->value,
            ];
        });
    }

    /**
     * Member CE (association screen): linked active members' CE against their Texas licence.
     *
     * @return array{counts: array{done: int, on_track: int, behind: int, overdue: int, no_licence: int, not_linked: int}, members: list<CeRow>}
     */
    public function ce(Organisation $association, ?string $filter = null, ?CarbonImmutable $today = null): array
    {
        $this->association($association);
        $today ??= CarbonImmutable::today();
        $records = $this->platform(static fn () => AssociationMember::query()->where('organisation_id', $association->id)->where('status', 'active')->orderBy('last_name')->limit(5000)->get());
        $counts = ['done' => 0, 'on_track' => 0, 'behind' => 0, 'overdue' => 0, 'no_licence' => 0, 'not_linked' => 0];
        $rows = [];
        $inputs = $this->ceInputs($records);

        foreach ($records as $m) {
            [$ce, $req] = $this->ceOf($m, $today, $inputs);
            $counts[$ce]++;

            if ($filter !== null && $filter !== $ce) {
                continue;
            }

            $nudged = Cache::get(self::nudgeKey($association, $m));
            $rows[] = [
                'id' => $m->id, 'nrds_id' => $m->nrds_id, 'name' => $m->name(), 'office_name' => $m->office_name, 'ce' => $ce,
                'hours_done' => $req['hours_done'] ?? 0.0, 'hours_required' => $req['hours_required'] ?? 0.0, 'due_on' => $req['due_on'] ?? null, 'days_left' => $req['days_left'] ?? null,
                'nudged_at' => is_string($nudged) ? $nudged : null,
            ];
        }

        // Most urgent first.
        $order = ['overdue' => 0, 'behind' => 1, 'on_track' => 2, 'no_licence' => 3, 'not_linked' => 4, 'done' => 5];
        usort($rows, static fn (array $a, array $b): int => [$order[$a['ce']], $a['days_left'] ?? 99999] <=> [$order[$b['ce']], $b['days_left'] ?? 99999]);

        return ['counts' => $counts, 'members' => array_slice($rows, 0, 500)];
    }

    /**
     * Nudges members about their CE: those listed, or everyone behind or overdue. Once a week each.
     *
     * @param  list<int>|null  $ids
     * @return array{sent: int, skipped: int}
     */
    public function nudge(Organisation $association, User $actor, ?array $ids, ?CarbonImmutable $today = null): array
    {
        $this->association($association);
        $today ??= CarbonImmutable::today();
        $query = AssociationMember::query()->where('organisation_id', $association->id)->where('status', 'active')->whereNotNull('user_id');
        $records = $this->platform(static fn () => ($ids === null ? $query : $query->whereIn('id', $ids))->with('user')->get());
        $sent = 0;
        $skipped = 0;
        $inputs = $this->ceInputs($records);

        foreach ($records as $m) {
            [$ce, $req] = $this->ceOf($m, $today, $inputs);

            if (! in_array($ce, ['behind', 'overdue', 'on_track'], true) || $req === null || ($ids === null && $ce === 'on_track') || ! Cache::add(self::nudgeKey($association, $m), now()->toIso8601String(), now()->addDays(self::NUDGE_DAYS))) {
                $skipped++;

                continue;
            }

            $m->user?->notify(new CeNudge($association->name, $req['hours_left'], (string) $req['due_on']));
            $sent++;
        }

        $this->record('association.ce_nudged', $association, ['sent' => $sent, 'skipped' => $skipped], $actor);

        return ['sent' => $sent, 'skipped' => $skipped];
    }

    /**
     * @return array{added: int, updated: int, dropped: int, linked: int}
     */
    private function apply(Organisation $association, MembershipFeed $feed): array
    {
        $counts = ['added' => 0, 'updated' => 0, 'dropped' => 0, 'linked' => 0];
        $seen = [];

        foreach ($feed->members($association) as $row) {
            $seen[] = $row['nrds_id'];
            $member = AssociationMember::query()->firstOrNew(['organisation_id' => $association->id, 'nrds_id' => $row['nrds_id']]);
            $was = $member->exists ? $member->only(['first_name', 'last_name', 'email', 'member_type', 'status', 'local_association', 'office_name', 'licence_number']) : null;
            $member->forceFill([...$row, 'synced_at' => now(), 'dropped_at' => $row['status'] === 'dropped' ? ($member->dropped_at ?? now()) : null]);

            if ($was === null) {
                $counts['added']++;
            } elseif ($member->isDirty(array_keys($was))) {
                $counts['updated']++;
            }

            $member->save();

            if ($member->user_id === null && $member->status === 'active' && $member->email !== null) {
                $user = User::query()->whereRaw('lower(email) = ?', [mb_strtolower($member->email)])->whereNotNull('email_verified_at')->first();

                if ($user !== null && ! AssociationMember::query()->where('organisation_id', $association->id)->where('user_id', $user->id)->exists()) {
                    $member->forceFill(['user_id' => $user->id, 'linked_at' => now()])->save();
                    $counts['linked']++;
                }
            }
        }

        // A full feed: anyone missing is no longer a member.
        $counts['dropped'] = AssociationMember::query()->where('organisation_id', $association->id)->whereNotIn('nrds_id', $seen)->where('status', '!=', 'dropped')
            ->update(['status' => 'dropped', 'dropped_at' => now(), 'updated_at' => now()]);

        return $counts;
    }

    /**
     * Each linked member's Texas licence and CE completions, loaded once for
     * the whole list (two queries, not two per member).
     *
     * @param  iterable<AssociationMember>  $records
     * @return array{licences: Collection<int, Licence>, completions: Collection<int, CeCompletion>}
     */
    private function ceInputs(iterable $records): array
    {
        $users = [];

        foreach ($records as $m) {
            if ($m->user_id !== null) {
                $users[] = $m->user_id;
            }
        }

        return $this->platform(static fn (): array => [
            // The newest active or inactive Texas licence per person.
            'licences' => Licence::query()->whereIn('user_id', $users)->where('state_code', 'TX')->whereIn('status', [LicenceStatus::Active, LicenceStatus::Inactive])
                ->orderBy('id')->get()->keyBy('user_id')->toBase(),
            'completions' => CeCompletion::query()->whereIn('user_id', $users)->where('state_code', 'TX')->orderBy('completed_on')->get()->toBase(),
        ]);
    }

    /**
     * @param  array{licences: Collection<int, Licence>, completions: Collection<int, CeCompletion>}  $inputs
     * @return array{0: 'done'|'on_track'|'behind'|'overdue'|'no_licence'|'not_linked', 1: array{due_on: string|null, days_left: int|null, hours_required: float, hours_done: float, hours_left: float, complete: bool}|null}
     */
    private function ceOf(AssociationMember $m, CarbonImmutable $today, array $inputs): array
    {
        if ($m->user_id === null) {
            return ['not_linked', null];
        }

        $licence = $inputs['licences']->get($m->user_id);
        $req = $licence === null ? null : $this->requirements->for($licence, $today, $inputs['completions']);

        if ($req === null) {
            return ['no_licence', null];
        }

        $state = match (true) {
            $req['complete'] => 'done',
            $req['days_left'] !== null && $req['days_left'] < 0 => 'overdue',
            // Behind: under six months left and less than half done, or under 60 days with anything left.
            $req['days_left'] !== null && ($req['days_left'] <= 60 || ($req['days_left'] <= 180 && $req['hours_done'] < $req['hours_required'] / 2)) => 'behind',
            default => 'on_track',
        };

        return [$state, ['due_on' => $req['due_on'], 'days_left' => $req['days_left'], 'hours_required' => $req['hours_required'], 'hours_done' => $req['hours_done'], 'hours_left' => $req['hours_left'], 'complete' => $req['complete']]];
    }

    private function match(Organisation $association, ?string $nrds, ?string $email): ?AssociationMember
    {
        return $this->platform(static function () use ($association, $nrds, $email): ?AssociationMember {
            if ($nrds !== null && $nrds !== '') {
                $byNrds = AssociationMember::query()->where('organisation_id', $association->id)->where('nrds_id', $nrds)->first();

                if ($byNrds !== null) {
                    return $byNrds;
                }
            }

            return $email === null ? null : AssociationMember::query()->where('organisation_id', $association->id)->whereRaw('lower(email) = ?', [mb_strtolower($email)])->orderByRaw("case status when 'active' then 0 else 1 end")->first();
        });
    }

    private function feed(): MembershipFeed
    {
        return match ($this->registry->mode(self::INTEGRATION)) {
            IntegrationMode::Off => throw ValidationException::withMessages(['sync' => __('associations.errors.off')]),
            IntegrationMode::Simulator => new SimulatedMembershipFeed,
            // The association's API driver is added once its access is confirmed (ADR 0088); until then CSV.
            default => throw ValidationException::withMessages(['sync' => __('associations.errors.noFeed')]),
        };
    }

    private function association(Organisation $association): void
    {
        if ($association->type !== OrganisationType::Association) {
            throw new NotFoundHttpException;
        }
    }

    private static function nudgeKey(Organisation $association, AssociationMember $m): string
    {
        return 'reos:association:ce-nudge:'.$association->id.':'.$m->id;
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
