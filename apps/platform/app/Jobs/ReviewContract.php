<?php

declare(strict_types=1);

namespace App\Jobs;

use App\ContractReview\ContractReviews;
use App\Models\ContractReview;
use App\Queue\FairlyQueued;
use App\Queue\FairPerTenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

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
        $review = ContractReview::query()->find($this->reviewId, ['user_id', 'organisation_id']);

        return $review?->organisation_id !== null ? 'org:'.$review->organisation_id : 'user:'.($review->user_id ?? 0);
    }

    public function handle(ContractReviews $reviews): void
    {
        $review = ContractReview::query()->find($this->reviewId);

        if ($review !== null) {
            $reviews->run($review);
        }
    }
}
