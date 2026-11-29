<?php

declare(strict_types=1);

namespace App\Http\Resources\Beta;

use App\Models\ProblemReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A problem report as its sender sees it (B19.4).
 *
 * @property-read ProblemReport $resource
 */
final class ProblemReportResource extends JsonResource
{
    /** @return array{id: string, kind: string, status: string, created_at: string|null} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->uuid,
            /** broken, hard or idea. */
            'kind' => $this->resource->kind,
            /** new until REOS looks at it. */
            'status' => $this->resource->status,
            /** @format date-time */
            'created_at' => $this->resource->created_at?->toIso8601String(),
        ];
    }
}
