<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Whether scheduled work is running, for `GET /api/v1/health/scheduler`
 * (B19.3, ADR 0099).
 *
 * @property-read array{ok: bool, checked_at: \DateTimeInterface|null} $resource
 */
final class SchedulerHealthResource extends JsonResource
{
    /**
     * A bare object, like `/health`, so uptime monitors can read `status`.
     *
     * @var string|null
     */
    public static $wrap = null;

    /**
     * @return array{status: 'ok'|'stale', checked_at: string|null}
     */
    public function toArray(Request $request): array
    {
        return [
            /** `ok` when the minute health check ran in the last three minutes; `stale` otherwise. */
            'status' => $this->resource['ok'] ? 'ok' : 'stale',
            /**
             * When the last health check ran (ISO 8601), or null if it never has.
             *
             * @format date-time
             */
            'checked_at' => $this->resource['checked_at']?->format(DATE_ATOM),
        ];
    }
}
