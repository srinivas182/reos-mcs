<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Provider;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\ProviderNetwork\ProviderReviews;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** A provider's reviews (B18.1a): what agents said, and Report for one that breaks the rules. */
final class ReviewsController extends Controller
{
    /**
     * My reviews.
     *
     * Every review of my profile, newest first, with whether I reported it and REOS's decision. Removed reviews don't count in the average.
     *
     * @response array{data: array{average: float|null, count: int, reviews: list<array{id: string, rating: int, body: string|null, agent: string, at: string|null, reported: bool, decision: 'kept'|'removed'|null}>}}
     */
    public function index(#[CurrentUser] User $user, ProviderReviews $reviews): JsonResponse
    {
        return response()->json(['data' => $reviews->mine($user)]);
    }

    /**
     * Report a review.
     *
     * It stays up until REOS decides; REOS keeps it or removes it and tells you.
     *
     * @response array{data: array{average: float|null, count: int, reviews: list<array{id: string, rating: int, body: string|null, agent: string, at: string|null, reported: bool, decision: 'kept'|'removed'|null}>}}
     */
    public function report(string $review, Request $request, #[CurrentUser] User $user, ProviderReviews $reviews): JsonResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $reviews->report($user, $review, $request->string('reason')->toString());

        return response()->json(['data' => $reviews->mine($user)]);
    }

    /**
     * Take a report back.
     *
     * @response array{data: array{average: float|null, count: int, reviews: list<array{id: string, rating: int, body: string|null, agent: string, at: string|null, reported: bool, decision: 'kept'|'removed'|null}>}}
     */
    public function unreport(string $review, #[CurrentUser] User $user, ProviderReviews $reviews): JsonResponse
    {
        $reviews->report($user, $review, null);

        return response()->json(['data' => $reviews->mine($user)]);
    }
}
