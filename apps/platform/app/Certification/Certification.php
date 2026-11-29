<?php

declare(strict_types=1);

namespace App\Certification;

use App\Connections\ConnectorRegistry;
use App\Models\CertificationRun;
use App\Models\Connection;
use App\Models\IntegrationReview;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Integrations\IntegrationHub;
use App\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;

/**
 * Integration certification board (B18.3, ADR 0095): each connector's
 * latest run per level, whether it's certified for the pilot, the pilot
 * accounts it can run against, and its partner review.
 *
 * @phpstan-import-type Step from CertificationSuite
 *
 * @phpstan-type RunRow array{id: string, status: string, at: string|null, steps: list<Step>, by: string|null}
 * @phpstan-type Row array{id: string, name: string, category: string, mode: string, runs: array{simulator: RunRow|null, sandbox: RunRow|null, live: RunRow|null}, certified: 'pilot'|'simulator'|null, review: array{status: string, reference: string|null, submitted_on: string|null, decided_on: string|null, notes: string|null}, pilots: list<array{id: int, label: string|null, mode: string}>}
 */
final readonly class Certification
{
    public function __construct(private CertificationSuite $suite, private ConnectorRegistry $registry, private IntegrationHub $hub, private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return array{rows: list<Row>, totals: array{integrations: int, simulator: int, pilot: int}} */
    public function board(): array
    {
        $ids = $this->suite->certifiable();
        $runs = CertificationRun::query()->whereIn('id', CertificationRun::query()->selectRaw('max(id)')->whereIn('integration_id', $ids)->groupBy('integration_id', 'level'))->with('runner:id,name')->get();
        $reviews = IntegrationReview::query()->whereIn('integration_id', $ids)->get()->keyBy('integration_id');
        $pilots = $this->tenancy->asPlatform(static fn () => Connection::query()->whereIn('integration_id', $ids)->whereIn('mode', ['sandbox', 'live'])->get(['id', 'integration_id', 'account_label', 'mode']))->groupBy('integration_id');
        $rows = [];

        foreach ($ids as $id) {
            $definition = $this->registry->definition($id);
            if ($definition === null) {
                continue;
            }

            $mine = $runs->where('integration_id', $id)->keyBy('level');
            $row = static fn (?CertificationRun $r): ?array => $r === null ? null : ['id' => $r->uuid, 'status' => $r->status, 'at' => $r->created_at?->toIso8601String(), 'steps' => $r->steps, 'by' => $r->runner?->name];
            $review = $reviews->get($id);
            $reviewStatus = $review->status ?? (in_array($definition->accessStatus, IntegrationReview::STATUSES, true) ? $definition->accessStatus : 'not_started');
            $pilotPassed = in_array('passed', [$mine->get('sandbox')?->status, $mine->get('live')?->status], true);

            $rows[] = [
                'id' => $id, 'name' => $definition->name, 'category' => $definition->category, 'mode' => $this->hub->status($definition)->mode->value,
                'runs' => ['simulator' => $row($mine->get('simulator')), 'sandbox' => $row($mine->get('sandbox')), 'live' => $row($mine->get('live'))],
                // Decision 5: certified for the pilot at sandbox or live, with the partner's approval where one is needed.
                'certified' => $pilotPassed && in_array($reviewStatus, ['approved', 'not_needed'], true) ? 'pilot' : ($mine->get('simulator')?->status === 'passed' ? 'simulator' : null),
                'review' => ['status' => $reviewStatus, 'reference' => $review?->reference, 'submitted_on' => $review?->submitted_on?->toDateString(), 'decided_on' => $review?->decided_on?->toDateString(), 'notes' => $review?->notes],
                'pilots' => array_values($pilots->get($id, collect())->map(static fn (Connection $c): array => ['id' => $c->id, 'label' => $c->account_label, 'mode' => $c->mode->value])->all()),
            ];
        }

        return ['rows' => $rows, 'totals' => [
            'integrations' => count($rows),
            'simulator' => count(array_filter($rows, static fn (array $r): bool => $r['certified'] !== null)),
            'pilot' => count(array_filter($rows, static fn (array $r): bool => $r['certified'] === 'pilot')),
        ]];
    }

    /**
     * Records the partner review, audited.
     *
     * @param  array{status: string, reference: string|null, submitted_on: string|null, decided_on: string|null, notes: string|null}  $values
     *
     * @throws ValidationException
     */
    public function review(string $integrationId, array $values, User $actor): void
    {
        if (! in_array($integrationId, $this->suite->certifiable(), true)) {
            throw ValidationException::withMessages(['integration' => __('certification.errors.unknown')]);
        }

        $review = IntegrationReview::query()->find($integrationId);
        $before = $review?->status;
        IntegrationReview::query()->updateOrCreate(['integration_id' => $integrationId], [...$values, 'updated_by' => $actor->id]);
        $this->audit->record('integration.review_updated', IntegrationHub::AUDIT_SUBJECT, $integrationId, ['before' => $before, 'after' => $values['status']], $actor);
    }
}
