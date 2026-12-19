<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Catalogue\CatalogueStatus;
use App\Integrations\Checks\CheckOutcome;
use App\Integrations\IntegrationMode;
use App\Models\CatalogueSetting;
use App\Models\IntegrationCheck;
use App\Models\IntegrationSetting;
use App\Models\PlatformAlert;
use App\Services\Catalogue\IntegrationCatalogue;
use App\Services\Integrations\IntegrationHub;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Throwable;

/**
 * Platform health (B18.2, ADR 0094, back office): services, queues, errors
 * and every integration's health in one place, with open alerts.
 *
 * @phpstan-type IntegrationRow array{id: string, name: string, category: string, mode: string, paused: 'kill_switch'|'health'|null, last_check: array{outcome: string, environment: string, at: string, message: string}|null, failures: int, connections: int, demand: int}
 * @phpstan-type FailedJob array{id: string, job: string, queue: string, failed_at: string, error: string}
 * @phpstan-type Board array{services: array{ok: bool|null, checked_at: string|null, parts: array<string, array{ok: bool, ms: int}>, uptime_day: float|null, uptime_month: float|null}, queues: array{waiting: list<array{queue: string, size: int|null}>, failed: int, failed_jobs: list<FailedJob>}, errors: array{requests: int, errors: int, rate: float|null}, integrations: list<IntegrationRow>, alerts: list<array{id: int, kind: string, subject: string, detail: string|null, opened_at: string, resolved_at: string|null}>, live: array{paused: list<string>, changed_at: string, ttl: int}}
 */
final readonly class PlatformHealth
{
    public function __construct(private IntegrationHub $hub, private IntegrationCatalogue $catalogue, private LiveIntegrationStatus $live) {}

    /** @return Board */
    public function board(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $latest = HealthChecks::latest();

        return [
            'services' => [
                'ok' => $latest['ok'] ?? null, 'checked_at' => $latest['checked_at'] ?? null, 'parts' => $latest['parts'] ?? [],
                'uptime_day' => HealthChecks::uptime(1), 'uptime_month' => HealthChecks::uptime(30),
            ],
            'queues' => $this->queues(),
            'errors' => $this->errors($now),
            'integrations' => $this->integrations(),
            'alerts' => array_values(PlatformAlert::query()->where(static fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', $now->subDay()))
                ->orderByRaw('resolved_at is not null')->latest('opened_at')->limit(50)->get()
                ->map(static fn (PlatformAlert $a): array => ['id' => $a->id, 'kind' => $a->kind, 'subject' => $a->subject, 'detail' => $a->detail, 'opened_at' => $a->opened_at->toIso8601String(), 'resolved_at' => $a->resolved_at?->toIso8601String()])->all()),
            'live' => $this->live->current(),
        ];
    }

    /** @return array{waiting: list<array{queue: string, size: int|null}>, failed: int, failed_jobs: list<FailedJob>} */
    private function queues(): array
    {
        $waiting = [];

        foreach (PlatformOverview::QUEUES as $queue) {
            try {
                $size = Queue::size($queue);
            } catch (Throwable) {
                $size = null;
            }
            $waiting[] = ['queue' => $queue, 'size' => $size];
        }

        return ['waiting' => $waiting, 'failed' => DB::table('failed_jobs')->count(), 'failed_jobs' => self::failedJobs()];
    }

    /**
     * The latest failed jobs, so they can be read and retried (S23.13, B314): the
     * job's name, its queue, when and the first line of the error.
     *
     * @return list<FailedJob>
     */
    private static function failedJobs(): array
    {
        return array_values(DB::table('failed_jobs')->latest('failed_at')->limit(20)->get(['uuid', 'queue', 'payload', 'exception', 'failed_at'])
            ->map(static function (object $row): array {
                $payload = json_decode(is_string($row->payload ?? null) ? $row->payload : '', true);
                $name = is_array($payload) && is_string($payload['displayName'] ?? null) ? $payload['displayName'] : '';
                $error = is_string($row->exception ?? null) ? strtok($row->exception, "\n") : '';

                return [
                    'id' => is_string($row->uuid ?? null) ? $row->uuid : '',
                    'job' => class_basename($name),
                    'queue' => is_string($row->queue ?? null) ? $row->queue : '',
                    'failed_at' => CarbonImmutable::parse(is_string($row->failed_at ?? null) ? $row->failed_at : 'now')->toIso8601String(),
                    'error' => mb_substr(is_string($error) ? $error : '', 0, 300),
                ];
            })->all());
    }

    /** @return array{requests: int, errors: int, rate: float|null} Over the last 24 hours. */
    private function errors(CarbonImmutable $now): array
    {
        $row = DB::table('request_metrics')->where('minute', '>=', $now->subDay())->selectRaw('coalesce(sum(requests), 0) as r, coalesce(sum(errors), 0) as e')->first();
        $requests = is_object($row) && is_numeric($row->r ?? null) ? (int) $row->r : 0;
        $errors = is_object($row) && is_numeric($row->e ?? null) ? (int) $row->e : 0;

        return ['requests' => $requests, 'errors' => $errors, 'rate' => $requests === 0 ? null : round($errors * 100 / $requests, 2)];
    }

    /** @return list<IntegrationRow> Paused first, then failing, then by name. */
    private function integrations(): array
    {
        $killed = array_flip(CatalogueSetting::query()->where('status', CatalogueStatus::Paused->value)->pluck('integration_id')->map(static fn (mixed $id): string => is_string($id) ? $id : '')->all());
        $failures = IntegrationSetting::query()->pluck('consecutive_failures', 'integration_id');
        $checks = IntegrationCheck::query()->whereIn('id', IntegrationCheck::query()->selectRaw('max(id)')->groupBy('integration_id'))->get()->keyBy('integration_id');
        $connected = $this->catalogue->connectedCounts();
        $demand = $this->catalogue->demand();
        $rows = [];

        foreach ($this->hub->overview() as ['definition' => $definition, 'status' => $status]) {
            if ($definition->kind !== 'integration') {
                continue;
            }

            $check = $checks->get($definition->id);
            $failed = $failures->get($definition->id);
            $rows[] = [
                'id' => $definition->id, 'name' => $definition->name, 'category' => $definition->category, 'mode' => $status->mode->value,
                'paused' => isset($killed[$definition->id]) ? 'kill_switch' : ($status->pausedAt !== null ? 'health' : null),
                'last_check' => $check instanceof IntegrationCheck ? ['outcome' => $check->outcome->value, 'environment' => $check->environment->value, 'at' => $check->created_at->toIso8601String(), 'message' => $check->message] : null,
                'failures' => is_numeric($failed) ? (int) $failed : 0,
                'connections' => $connected[$definition->id] ?? 0,
                'demand' => $demand[$definition->id] ?? 0,
            ];
        }

        $rank = static fn (array $r): int => $r['paused'] !== null ? 0 : (($r['last_check']['outcome'] ?? null) === CheckOutcome::Failed->value ? 1 : ($r['mode'] === IntegrationMode::Off->value ? 3 : 2));
        usort($rows, static fn (array $a, array $b): int => [$rank($a), $a['name']] <=> [$rank($b), $b['name']]);

        return $rows;
    }
}
