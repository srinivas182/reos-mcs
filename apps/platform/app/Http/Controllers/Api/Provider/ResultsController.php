<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\ProviderNetwork\ProviderResults;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * A provider's results (B21.4, ADR 0108): requests and how agents answered,
 * agents who connected, connections, reply time, files and rating, month by
 * month. Never referral fees or closings (RESPA).
 */
final class ResultsController extends Controller
{
    /**
     * Your results.
     *
     * The last six months: requests you sent and how agents answered (yes, no, no answer, still waiting), agents who connected with you from the directory, the agents you're connected with now, your median reply time to an agent's first message (last 90 days), files shared with you, and your rating.
     *
     * @response array{data: array{since: string, totals: array{sent: int, accepted: int, declined: int, no_answer: int, waiting: int, connected: int, connections: int, files: int}, rate: int|null, reply_minutes: int|null, rating: array{average: float|null, count: int}, months: list<array{month: string, sent: int, accepted: int, connected: int}>}}
     */
    public function index(#[CurrentUser] User $user, ProviderResults $results): JsonResponse
    {
        return response()->json(['data' => $results->for($user)]);
    }
}
