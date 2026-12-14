<?php

declare(strict_types=1);

namespace App\Jobs;

use App\ContractReview\ContractReviews;
use App\Models\ContractReview;
use App\Queue\FairlyQueued;
use App\Queue\FairPerTenant;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/** A contract review, in the background (A12.2): about 20–40 seconds with Claude. */
final class ReviewContract implements FairlyQueued, ShouldQueue
{
    use Queueable;

    /** One real attempt; waiting for a fair turn doesn't count (A19.1). */
    public int $maxExceptions = 1;

    public int $timeout = 120;

    public function __construct(public readonly int $reviewId) {}

    public function retryUntil(): CarbonImmutable
    {
        return CarbonImmutable::now()->addMinutes(15);
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [FairPerTenant::for($this)];
    }

    public function fairKey(): string
    {
        $review = self::review($this->reviewId, ['user_id', 'organisation_id']);

        return $review?->organisation_id !== null ? 'org:'.$review->organisation_id : 'user:'.($review->user_id ?? 0);
    }

    /**
     * Runs in the review's own tenant (or as the person, for one with no
     * brokerage), whatever scope queued it (S23.4): a review the worker
     * couldn't see used to stay on "Reading the pages" forever.
     */
    public function handle(ContractReviews $reviews, Tenancy $tenancy): void
    {
        $review = self::review($this->reviewId);

        if ($review === null) {
            Log::warning('contract_review.missing', ['review' => $this->reviewId]);

            return;
        }

        $tenancy->run($review->organisation_id, static fn () => $reviews->run($review));
    }

    /** Out of time or attempts: the agent sees it failed and can try again, instead of waiting forever. */
    public function failed(?Throwable $e): void
    {
        Log::warning('contract_review.job_failed', ['review' => $this->reviewId, 'error' => $e?->getMessage()]);
        $review = self::review($this->reviewId);

        if ($review !== null && $review->status === 'reviewing') {
            app(Tenancy::class)->asPlatform(static fn () => $review->forceFill(['status' => 'failed', 'step' => 'done', 'error' => 'contracts.errors.unreadable'])->save());
        }
    }

    /**
     * The review, found by id whatever the current tenant scope.
     *
     * @param  list<string>  $columns
     */
    private static function review(int $id, array $columns = ['*']): ?ContractReview
    {
        return app(Tenancy::class)->asPlatform(static fn (): ?ContractReview => ContractReview::query()->find($id, $columns));
    }
}
