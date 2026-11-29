<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teaching;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\NudgeRequest;
use App\Http\Requests\Teaching\ReplyRequest;
use App\Models\User;
use App\Teaching\InstructorInsights;
use App\Teaching\SessionReviews;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Teaching on the web (A18.3): Students, Insights and Reviews. */
final class TeachingPagesController extends Controller
{
    public function students(#[CurrentUser] User $user, InstructorInsights $insights): Response
    {
        return Inertia::render('teaching/students', ['students' => $insights->students($user)]);
    }

    public function insights(#[CurrentUser] User $user, InstructorInsights $insights): Response
    {
        return Inertia::render('teaching/insights', ['insights' => $insights->insights($user, app()->getLocale())]);
    }

    public function nudge(NudgeRequest $request, #[CurrentUser] User $user, InstructorInsights $insights): RedirectResponse
    {
        $sent = $insights->nudge($user, $request->topic(), $request->lessonId(), $request->note());

        return back()->with('success', __('teaching.nudge.sent', ['count' => $sent['sent']]));
    }

    public function reviews(#[CurrentUser] User $user, SessionReviews $reviews): Response
    {
        abort_unless($user->can('learning.teach') || $user->can('mentees.support'), 403);

        return Inertia::render('teaching/reviews', ['reviews' => $reviews->for($user)]);
    }

    public function reply(string $booking, ReplyRequest $request, #[CurrentUser] User $user, SessionReviews $reviews): RedirectResponse
    {
        $reviews->reply($user, $booking, $request->string('reply')->toString());

        return back()->with('success', __('teaching.reviews.saved'));
    }
}
