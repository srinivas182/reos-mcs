<?php

declare(strict_types=1);

namespace App\Queue;

use Closure;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Fair queues per tenant (A19.1, ADR 0096): job middleware that lets each
 * tenant run at most its share of heavy jobs a minute. A brokerage
 * importing 40,000 contacts, or pushing a whole CRM back, waits its turn
 * instead of holding the workers while everyone else's jobs queue behind.
 * Over the share, the job goes back on the queue for a few seconds.
 */
final readonly class FairPerTenant
{
    public function __construct(private string $key, private int $perMinute) {}

    public static function for(FairlyQueued $job): self
    {
        $share = config('reos.queues.tenant_jobs_per_minute', 120);

        return new self($job->fairKey(), is_int($share) ? $share : 120);
    }

    public function handle(object $job, Closure $next): void
    {
        $key = 'fair-queue:'.$this->key;

        if (RateLimiter::tooManyAttempts($key, $this->perMinute)) {
            if (method_exists($job, 'release')) {
                $job->release(max(1, RateLimiter::availableIn($key)));
            }

            return;
        }

        RateLimiter::hit($key, 60);
        $next($job);
    }
}
