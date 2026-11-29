<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SchedulerHealthResource;
use App\Monitoring\HealthChecks;
use Illuminate\Http\JsonResponse;

/**
 * Is the scheduler running? (B19.3, ADR 0099.)
 *
 * Every alert in REOS is raised by a scheduled job, so a stopped scheduler
 * would also stop the alert that should report it. An uptime monitor outside
 * AWS calls this every minute and pages on-call when it answers 503.
 */
final class SchedulerHealthController extends Controller
{
    /**
     * Check scheduled work is running.
     *
     * Answers 200 when the minute health check ran in the last three minutes,
     * and 503 when it didn't. Needs no authentication and shows no data.
     *
     * @unauthenticated
     *
     * @response 200 array{status: 'ok', checked_at: string}
     * @response 503 array{status: 'stale', checked_at: string|null}
     */
    public function __invoke(HealthChecks $checks): JsonResponse
    {
        $state = $checks->schedulerRunning();

        return (new SchedulerHealthResource($state))->response()->setStatusCode($state['ok'] ? 200 : 503);
    }
}
