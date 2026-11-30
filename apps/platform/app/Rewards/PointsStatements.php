<?php

declare(strict_types=1);

namespace App\Rewards;

use App\Billing\Ledger\Ledger;
use App\Enums\OrganisationType;
use App\Models\LedgerEntry;
use App\Models\Organisation;
use App\Models\PointsCampaign;
use App\Models\PointsStatement;
use App\Models\SessionBooking;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A brokerage's monthly points statement (B21.5, ADR 0109): what it owes
 * REOS for points, at 1 point = 1 cent.
 *
 * - **Campaigns:** the bonus points its campaigns gave, one line per
 *   campaign (with the team, for a team's campaign).
 * - **Mentor sessions:** the points its agents spent with its own mentors
 *   (A17.1, decision 1), one line per mentor, less refunds.
 *
 * Everything comes from the brokerage's points account in the ledger, so a
 * statement always matches it. The month closes on the 1st (`closeAll`),
 * the designated broker sees it on Goals and rewards, and REOS marks it paid
 * on the tenant's Plan tab when the invoice is paid, which brings the
 * account back up by that much.
 *
 * @phpstan-type Line array{kind: string, label: string, team: string|null, count: int, points: int}
 * @phpstan-type Totals array{campaign_points: int, session_points: int, total_points: int, lines: list<Line>}
 * @phpstan-type Current array{month: string, campaign_points: int, session_points: int, total_points: int, lines: list<Line>}
 * @phpstan-type StatementRow array{id: string, month: string, campaign_points: int, session_points: int, total_points: int, lines: list<Line>, status: string, closed_at: string, paid_at: string|null, payment_note: string|null}
 */
final readonly class PointsStatements
{
    /** Ledger reasons that count on a statement. */
    private const REASONS = ['points_bonus', 'points_session_funded', 'points_session_unfunded'];

    public function __construct(private Ledger $ledger, private Tenancy $tenancy, private AuditLogger $audit) {}

    /**
     * The month's lines from the ledger (the month so far, or a closed one).
     *
     * @return Totals
     */
    public function totals(Organisation $brokerage, CarbonImmutable $month): array
    {
        $account = $this->ledger->find("organisation:{$brokerage->id}:points");
        $from = $month->startOfMonth();
        $empty = ['campaign_points' => 0, 'session_points' => 0, 'total_points' => 0, 'lines' => []];

        if ($account === null) {
            return $empty;
        }

        $entries = LedgerEntry::query()->where('ledger_account_id', $account->id)->whereIn('reason', self::REASONS)
            ->where('created_at', '>=', $from->utc())->where('created_at', '<', $from->addMonth()->utc())->get(['amount', 'reason', 'reference_id', 'memo']);

        // Campaigns: the memo is campaign:{id}:{day}:{goal}.
        $byCampaign = [];
        $agents = [];

        foreach ($entries->where('reason', 'points_bonus') as $entry) {
            $id = (int) explode(':', (string) $entry->memo)[1];
            $byCampaign[$id] = ($byCampaign[$id] ?? 0) - $entry->amount;
            $agents[$id][explode(':', (string) $entry->reference_id)[0]] = true;
        }

        $lines = [];
        $campaigns = PointsCampaign::query()->whereKey(array_keys($byCampaign))->with('team')->get()->keyBy('id');

        foreach ($byCampaign as $id => $points) {
            $campaign = $campaigns->get($id);
            $lines[] = ['kind' => 'campaign', 'label' => $campaign === null ? (string) __('rewards.statements.oldCampaign') : $campaign->title, 'team' => $campaign?->team?->name, 'count' => count($agents[$id] ?? []), 'points' => $points];
        }

        // Mentor sessions: the reference is session:{booking uuid}; refunds take them back.
        $sessions = [];

        foreach ($entries->whereIn('reason', ['points_session_funded', 'points_session_unfunded']) as $entry) {
            $uuid = Str::after((string) $entry->reference_id, 'session:');
            $sessions[$uuid] = ($sessions[$uuid] ?? 0) - $entry->amount;
        }

        $byMentor = [];
        $bookings = SessionBooking::query()->whereIn('uuid', array_keys($sessions))->with('instructor:id,name')->get(['uuid', 'instructor_id'])->keyBy('uuid');

        foreach ($sessions as $uuid => $points) {
            if ($points === 0) {
                continue;
            }

            $mentor = $bookings->get($uuid)?->instructor;
            $key = $mentor->id ?? 0;
            $byMentor[$key] ??= ['kind' => 'sessions', 'label' => $mentor === null ? (string) __('rewards.statements.mentor') : (string) $mentor->name, 'team' => null, 'count' => 0, 'points' => 0];
            $byMentor[$key]['count']++;
            $byMentor[$key]['points'] += $points;
        }

        $campaignPoints = array_sum(array_column($lines, 'points'));
        $sessionPoints = array_sum(array_column($byMentor, 'points'));
        usort($lines, static fn (array $a, array $b): int => $b['points'] <=> $a['points']);
        $mentors = array_values($byMentor);
        usort($mentors, static fn (array $a, array $b): int => $b['points'] <=> $a['points']);

        return ['campaign_points' => $campaignPoints, 'session_points' => $sessionPoints, 'total_points' => $campaignPoints + $sessionPoints, 'lines' => [...$lines, ...$mentors]];
    }

    /** Closes a month for one brokerage: once, and only when there's something on it. */
    public function close(Organisation $brokerage, CarbonImmutable $month): ?PointsStatement
    {
        $month = $month->startOfMonth();

        return $this->tenancy->run($brokerage->id, function () use ($brokerage, $month): ?PointsStatement {
            $existing = PointsStatement::query()->where('organisation_id', $brokerage->id)->whereDate('month', $month->toDateString())->first();

            if ($existing !== null) {
                return $existing;
            }

            $totals = $this->totals($brokerage, $month);

            if ($totals['lines'] === []) {
                return null;
            }

            $statement = PointsStatement::query()->create([
                'uuid' => (string) Str::uuid7(), 'organisation_id' => $brokerage->id, 'month' => $month->toDateString(), ...$totals, 'closed_at' => now(),
            ]);
            $this->audit->record('points_statement.closed', 'points_statement', $statement->uuid, ['month' => $month->format('Y-m'), 'total_points' => $statement->total_points], null, $brokerage->id);

            return $statement;
        });
    }

    /** On the 1st: closes last month for every brokerage. Returns how many statements were made. */
    public function closeAll(?CarbonImmutable $now = null): int
    {
        $month = ($now ?? CarbonImmutable::now())->startOfMonth()->subMonth();
        $made = 0;
        $brokerages = $this->tenancy->asPlatform(static fn () => Organisation::query()->where('type', OrganisationType::Brokerage)->get());

        foreach ($brokerages as $brokerage) {
            $statement = $this->close($brokerage, $month);

            if ($statement !== null && $statement->wasRecentlyCreated) {
                $made++;
            }
        }

        return $made;
    }

    /**
     * What the brokerage sees: this month so far, and its statements.
     *
     * @return array{owed: int, current: Current, statements: list<StatementRow>}
     */
    public function forBrokerage(Organisation $brokerage, ?CarbonImmutable $now = null): array
    {
        $month = ($now ?? CarbonImmutable::now())->startOfMonth();
        $statements = $this->tenancy->run($brokerage->id, static fn () => PointsStatement::query()->where('organisation_id', $brokerage->id)->orderByDesc('month')->limit(12)->get());

        return [
            'owed' => array_sum($statements->where('status', PointsStatement::DUE)->map(static fn (PointsStatement $s): int => $s->total_points)->all()),
            'current' => ['month' => $month->format('Y-m'), ...$this->tenancy->run($brokerage->id, fn (): array => $this->totals($brokerage, $month))],
            'statements' => array_values($statements->map(self::row(...))->all()),
        ];
    }

    /** REOS records that a statement was paid (the tenant's Plan tab): once, audited. */
    public function markPaid(Organisation $brokerage, string $uuid, User $admin, string $note): PointsStatement
    {
        return $this->tenancy->run($brokerage->id, function () use ($brokerage, $uuid, $admin, $note): PointsStatement {
            return DB::transaction(function () use ($brokerage, $uuid, $admin, $note): PointsStatement {
                $statement = PointsStatement::query()->where('organisation_id', $brokerage->id)->where('uuid', $uuid)->lockForUpdate()->firstOrFail();

                if ($statement->status === PointsStatement::PAID) {
                    throw ValidationException::withMessages(['note' => __('rewards.statements.alreadyPaid')]);
                }

                $statement->forceFill(['status' => PointsStatement::PAID, 'paid_at' => now(), 'paid_by' => $admin->id, 'payment_note' => mb_substr(trim($note), 0, 200)])->save();
                // The brokerage's account comes back up by what it paid.
                $this->ledger->post('points_settled', [[$this->ledger->platform('points_settled'), -$statement->total_points], [$this->ledger->organisation($brokerage, 'points'), $statement->total_points]], 'points_statement', $statement->uuid, $statement->month->format('Y-m'));
                $this->audit->record('points_statement.paid', 'points_statement', $statement->uuid, ['month' => $statement->month->format('Y-m'), 'total_points' => $statement->total_points, 'note' => $statement->payment_note, 'before' => ['status' => PointsStatement::DUE], 'after' => ['status' => PointsStatement::PAID]], $admin, $brokerage->id);

                return $statement;
            });
        });
    }

    /** @return list<StatementRow> */
    public function list(Organisation $brokerage): array
    {
        return $this->forBrokerage($brokerage)['statements'];
    }

    /** @return StatementRow */
    private static function row(PointsStatement $s): array
    {
        return [
            'id' => $s->uuid, 'month' => $s->month->format('Y-m'), 'campaign_points' => $s->campaign_points, 'session_points' => $s->session_points, 'total_points' => $s->total_points,
            'lines' => $s->lines, 'status' => $s->status, 'closed_at' => $s->closed_at->toIso8601String(), 'paid_at' => $s->paid_at?->toIso8601String(), 'payment_note' => $s->payment_note,
        ];
    }
}
