<?php

declare(strict_types=1);

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\ProviderNetwork\ProviderReviews;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Reviews for providers on the web (B18.1a, provider journey). */
final class ReviewsPageController extends Controller
{
    public function index(#[CurrentUser] User $user, ProviderReviews $reviews): Response
    {
        return Inertia::render('provider/reviews', ['reviews' => $reviews->mine($user)]);
    }

    public function report(string $review, Request $request, #[CurrentUser] User $user, ProviderReviews $reviews): RedirectResponse
    {
        $request->validate(['reason' => ['required', 'string', 'max:300']]);
        $reviews->report($user, $review, $request->string('reason')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('moderation.provider.reported')]);

        return back();
    }

    public function unreport(string $review, #[CurrentUser] User $user, ProviderReviews $reviews): RedirectResponse
    {
        $reviews->report($user, $review, null);

        return back();
    }
}
