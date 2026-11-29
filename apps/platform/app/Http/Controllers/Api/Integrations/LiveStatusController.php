<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Integrations;

use App\Http\Controllers\Controller;
use App\Monitoring\LiveIntegrationStatus;
use Illuminate\Http\JsonResponse;

/** Which tools are paused now (B18.2): read by the apps every 30 seconds, and pushed silently on change. */
final class LiveStatusController extends Controller
{
    /**
     * Paused tools.
     *
     * Tools paused by the kill switch or by health checks. Cached for 30 seconds; a change is also pushed to phones as a silent update.
     *
     * @response array{data: array{paused: list<string>, changed_at: string, ttl: int}}
     */
    public function __invoke(LiveIntegrationStatus $live): JsonResponse
    {
        return response()->json(['data' => $live->current()])->header('Cache-Control', 'private, max-age='.LiveIntegrationStatus::TTL);
    }
}
