<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Authorization\Role;
use App\Models\BackupRun;
use App\Models\PlatformAlert;
use App\Notifications\PlatformAlertRaised;
use App\Services\Authorization\Memberships;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Alerts to REOS's super admins (B18.2, ADR 0094), checked every minute
 * after the health check:
 *
 * - **service:** the database, cache, queue or storage failed the last two checks;
 * - **queue:** more than 500 jobs waiting on a queue;
 * - **errors:** over 5% of at least 100 requests failed in the last 15 minutes;
 * - **integration:** a tool is paused (kill switch or health checks);
 * - **backup:** where backups run, no good database backup in 26 hours (B19.3);
 * - **failed_jobs:** more than 25 jobs failed in the last hour (B19.3).
 *
 * Each kind has a runbook in `docs/operations/runbooks/` (B19.3, ADR 0099).
 *
 * An alert opens once and notifies; it closes itself when the problem clears.
 */
final readonly class PlatformAlerts
{
    public const BACKLOG = 500;

    public const ERROR_RATE = 5.0;

    public const MIN_REQUESTS = 100;

    public const FAILED_JOBS = 25;

    public function __construct(private Memberships $memberships, private LiveIntegrationStatus $live) {}

    /** @return array{opened: int, resolved: int} */
    public function evaluate(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $problems = [...$this->services(), ...$this->queues(), ...$this->errors($now), ...$this->integrations(), ...$this->backups($now), ...$this->failedJobs($now)];
        $open = PlatformAlert::query()->whereNull('resolved_at')->get();
        $opened = 0;
        $resolved = 0;

        foreach ($problems as [$kind, $subject, $detail]) {
            if ($open->first(static fn (PlatformAlert $a): bool => $a->kind === $kind && $a->subject === $subject) !== null) {
                continue;
            }

            $alert = PlatformAlert::query()->create(['kind' => $kind, 'subject' => $subject, 'detail' => $detail, 'opened_at' => $now]);
            Notification::send($this->memberships->holders(Role::SuperAdmin), new PlatformAlertRaised($alert));
            $opened++;
        }

        $current = array_map(static fn (array $p): string => $p[0].':'.$p[1], $problems);

        foreach ($open as $alert) {
            if (! in_array($alert->kind.':'.$alert->subject, $current, true)) {
                $alert->forceFill(['resolved_at' => $now])->save();
                $resolved++;
            }
        }

        return ['opened' => $opened, 'resolved' => $resolved];
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function services(): array
    {
        $rows = DB::table('health_checks')->latest('checked_at')->limit(2)->pluck('parts');

        if ($rows->count() < 2) {
            return [];
        }

        $failing = null;

        foreach ($rows as $json) {
            $parts = is_string($json) ? json_decode($json, true) : null;
            $down = [];
            foreach (is_array($parts) ? $parts : [] as $name => $part) {
                if (is_string($name) && is_array($part) && ($part['ok'] ?? true) === false) {
                    $down[] = $name;
                }
            }
            $failing = $failing === null ? $down : array_values(array_intersect($failing, $down));
        }

        return array_map(static fn (string $s): array => ['service', $s, null], $failing ?? []);
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function queues(): array
    {
        $out = [];

        foreach (PlatformOverview::QUEUES as $queue) {
            try {
                $size = Queue::size($queue);
            } catch (Throwable) {
                continue;
            }

            if ($size > self::BACKLOG) {
                $out[] = ['queue', $queue, (string) $size];
            }
        }

        return $out;
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function errors(CarbonImmutable $now): array
    {
        $row = DB::table('request_metrics')->where('minute', '>=', $now->subMinutes(15))->selectRaw('coalesce(sum(requests), 0) as r, coalesce(sum(errors), 0) as e')->first();
        $requests = is_object($row) && is_numeric($row->r ?? null) ? (int) $row->r : 0;
        $errors = is_object($row) && is_numeric($row->e ?? null) ? (int) $row->e : 0;

        if ($requests < self::MIN_REQUESTS || $errors * 100 / $requests <= self::ERROR_RATE) {
            return [];
        }

        return [['errors', 'requests', round($errors * 100 / $requests, 1).'%']];
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function integrations(): array
    {
        return array_map(static fn (string $id): array => ['integration', $id, null], $this->live->current()['paused']);
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function backups(CarbonImmutable $now): array
    {
        if (! config()->boolean('reos.backups.expected')) {
            return [];
        }

        $hours = config()->integer('reos.backups.max_age_hours');
        $last = BackupRun::lastGood('database');

        return $last !== null && $last->finished_at->greaterThan($now->subHours($hours)) ? [] : [['backup', 'database', (string) $hours]];
    }

    /** @return list<array{0: string, 1: string, 2: string|null}> */
    private function failedJobs(CarbonImmutable $now): array
    {
        $failed = DB::table('failed_jobs')->where('failed_at', '>=', $now->subHour())->count();

        return $failed > self::FAILED_JOBS ? [['failed_jobs', 'jobs', (string) $failed]] : [];
    }
}
