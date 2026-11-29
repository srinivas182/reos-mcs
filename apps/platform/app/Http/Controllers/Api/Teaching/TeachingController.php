<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Teaching;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teaching\NudgeRequest;
use App\Http\Requests\Teaching\ReplyRequest;
use App\Models\User;
use App\Teaching\InstructorInsights;
use App\Teaching\SessionReviews;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * Teaching (A18.3, ADR 0091): the instructor's students, the most-missed
 * topics and questions across their courses, nudges, and session reviews
 * with replies (instructors and mentors).
 */
final class TeachingController extends Controller
{
    /**
     * My students.
     *
     * Everyone with progress in a course I teach: progress, last active, practice average over 30 days and whether they're at risk. At risk first.
     *
     * @response array{data: list<array{id: int, name: string, courses: list<array{id: int, title: string, percent: int, completed: bool}>, last_active: string|null, practice: int|null, at_risk: bool, reasons: list<'inactive'|'low_practice'>}>}
     */
    public function students(#[CurrentUser] User $user, InstructorInsights $insights): JsonResponse
    {
        abort_unless($user->can('learning.teach'), 403);

        return response()->json(['data' => $insights->students($user)]);
    }

    /**
     * Insights.
     *
     * The topics and questions my students missed most in the last 30 days, with the lesson to review from my courses.
     *
     * @response array{data: array{students: int, answers: int, topics: list<array{topic: 'agency'|'contracts'|'math'|'ownership'|'finance'|'state_rules', missed: int, answered: int, students: int, lesson: array{id: int, title: string}|null}>, questions: list<array{id: int, topic: 'agency'|'contracts'|'math'|'ownership'|'finance'|'state_rules', question: string, missed: int, answered: int}>, lessons: list<array{id: int, title: string, course: string}>}}
     */
    public function insights(#[CurrentUser] User $user, InstructorInsights $insights): JsonResponse
    {
        abort_unless($user->can('learning.teach'), 403);

        return response()->json(['data' => $insights->insights($user, app()->getLocale())]);
    }

    /**
     * Nudge the students who missed a topic.
     *
     * Sends a note and the lesson to review to each student who missed the topic in the last 30 days. Once per topic a week.
     *
     * @response array{sent: int}
     */
    public function nudge(NudgeRequest $request, #[CurrentUser] User $user, InstructorInsights $insights): JsonResponse
    {
        return response()->json($insights->nudge($user, $request->topic(), $request->lessonId(), $request->note()));
    }

    /**
     * My session reviews.
     *
     * Ratings that count (at least a day old and not held for review), newest first, with the average and my replies.
     *
     * @response array{data: array{average: float|null, count: int, stars: array<int, int>, reviews: list<array{uuid: string, student: string, rating: int, tags: list<string>, comment: string|null, topic: string, rated_at: string|null, reply: string|null, replied_at: string|null}>}}
     */
    public function reviews(#[CurrentUser] User $user, SessionReviews $reviews): JsonResponse
    {
        abort_unless($user->can('learning.teach') || $user->can('mentees.support'), 403);

        return response()->json(['data' => $reviews->for($user)]);
    }

    /**
     * Reply to a review.
     *
     * The student is told the first time; later saves edit the reply.
     *
     * @response array{data: array{uuid: string, student: string, rating: int, tags: list<string>, comment: string|null, topic: string, rated_at: string|null, reply: string|null, replied_at: string|null}}
     */
    public function reply(string $booking, ReplyRequest $request, #[CurrentUser] User $user, SessionReviews $reviews): JsonResponse
    {
        return response()->json(['data' => $reviews->reply($user, $booking, $request->string('reply')->toString())]);
    }
}
