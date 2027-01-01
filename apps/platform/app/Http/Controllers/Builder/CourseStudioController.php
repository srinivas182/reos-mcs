<?php

declare(strict_types=1);

namespace App\Http\Controllers\Builder;

use App\Authorization\Role;
use App\Content\Builder\CourseBuilder;
use App\Content\Review\LessonReviews;
use App\Content\Review\QuestionBank;
use App\Content\Studio\CourseStudio;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Authorization\ActiveRole;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * The course studio's actions (S23.23, web screen 43): make the videos of
 * chosen lessons, make one lesson's video again, approve every clean line
 * of a lesson, and move a lesson within its unit. Only the school's admins
 * and the course's instructors (the course lead on RealPod's own courses);
 * everyone else gets a 404.
 */
final class CourseStudioController extends Controller
{
    public function videos(Request $request, Course $course, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder, CourseStudio $studio): RedirectResponse
    {
        $this->allow($course, $user, $roles, $builder);
        $ids = $request->validate(['lessons' => ['required', 'array', 'min:1', 'max:200'], 'lessons.*' => ['integer']])['lessons'];
        $done = $studio->make($course, array_values(array_map(intval(...), (array) $ids)), $user);

        if ($done['started'] === 0) {
            throw ValidationException::withMessages(['lessons' => __('courseStudio.errors.nothingToMake')]);
        }

        return back()->with('success', trans_choice('courseStudio.toasts.making', $done['started'], ['count' => $done['started']]));
    }

    public function remake(Lesson $lesson, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder, CourseStudio $studio): RedirectResponse
    {
        $this->allow($lesson->course, $user, $roles, $builder);
        $studio->remake($lesson, $user);

        return back()->with('success', __('courseStudio.toasts.remaking'));
    }

    public function approveAll(Lesson $lesson, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder, LessonReviews $reviews): RedirectResponse
    {
        $this->allow($lesson->course, $user, $roles, $builder);
        $version = $reviews->latest($lesson);
        abort_if($version === null, 404);
        $count = $reviews->approveAll($version, $user);

        return back()->with('success', trans_choice('courseStudio.toasts.linesApproved', $count, ['count' => $count]));
    }

    /** Approves every question of the lesson still to review into the bank. */
    public function approveQuestions(Lesson $lesson, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder, LessonReviews $reviews, QuestionBank $bank): RedirectResponse
    {
        $this->allow($lesson->course, $user, $roles, $builder);
        $version = $reviews->latest($lesson);
        abort_if($version === null, 404);
        $items = ReviewItem::query()->where('lesson_version_id', $version->id)->where('kind', 'question')->where('status', 'to_review')->get();
        $items->each(static fn (ReviewItem $item) => $bank->approve($item, $user));

        return back()->with('success', trans_choice('courseStudio.toasts.questionsApproved', $items->count(), ['count' => $items->count()]));
    }

    /** The course's outcomes: what a learner will be able to do (Outcomes tab). */
    public function outcomes(Request $request, Course $course, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder, CourseStudio $studio): RedirectResponse
    {
        $this->allow($course, $user, $roles, $builder);
        $data = $request->validate(['outcomes' => ['present', 'array', 'max:12'], 'outcomes.*' => ['required', 'string', 'min:3', 'max:200']]);
        $studio->saveOutcomes($course, array_values(array_map(strval(...), (array) $data['outcomes'])), $user);

        return back()->with('success', __('courseStudio.toasts.outcomesSaved'));
    }

    public function reorder(Request $request, Lesson $lesson, #[CurrentUser] User $user, ActiveRole $roles, CourseBuilder $builder): RedirectResponse
    {
        $this->allow($lesson->course, $user, $roles, $builder);
        $builder->moveTo($lesson, (int) $request->validate(['index' => ['required', 'integer', 'min:0', 'max:500']])['index'], $user);

        return back();
    }

    private function allow(Course $course, User $user, ActiveRole $roles, CourseBuilder $builder): void
    {
        $membership = $roles->for($user);
        abort_unless($membership !== null && in_array($membership->role, [Role::SchoolAdmin, Role::Instructor, Role::SuperAdmin], true) && $builder->canEdit($user, $membership, $course), 404);
    }
}
