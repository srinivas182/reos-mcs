<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Billing\Entitlements;
use App\Billing\EntitlementSource;
use App\Content\Player\SeatTime;
use App\Enums\OnboardingPath;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Order;
use App\Models\PassAnnouncement;
use App\Models\QuizQuestion;
use App\Models\TestAttempt;
use App\Models\User;
use App\Practice\Tests;
use App\Practice\WeeklyReports;
use App\Studio\Celebrations\CandidateStudio;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sofia Reyes three weeks into her study (S23.1), as in the candidate
 * journey: the Texas diagnostic done, a drill most evenings (better each
 * week), a national-portion practice test and a full simulation, so
 * readiness, the streak, weekly progress and the study plan are real. She
 * has the full pre-license package (no locked lessons), is part-way through
 * the agency lessons in English, and shared last week's report with her
 * school. Her classmates practiced too (the instructor's insights), and
 * Tyler passed and shared it (Passes).
 *
 * Answers are chosen, not random: the same history every time. Safe to run
 * again: skipped once Sofia has submitted tests.
 */
final readonly class DemoCandidateProgress
{
    /** Days ago Sofia studied (a nine-day streak to yesterday, a gap, then the first two weeks). */
    private const DAYS = [21, 20, 19, 17, 16, 15, 14, 12, 9, 8, 7, 6, 5, 4, 3, 2, 1];

    public function __construct(
        private Tests $tests,
        private Entitlements $entitlements,
        private WeeklyReports $reports,
        private CandidateStudio $studio,
    ) {}

    public function seed(): void
    {
        $sofia = User::query()->where('email', Personas::email('sofia.reyes'))->first();

        if ($sofia === null || TestAttempt::query()->where('user_id', $sofia->id)->whereNotNull('submitted_at')->exists()) {
            return;
        }

        $today = CarbonImmutable::today('America/Chicago');
        // Setup done (S23.4, B008): she lands on her dashboard, not the three quick questions.
        $sofia->forceFill(['target_state' => 'TX', 'exam_month' => $today->addMonths(3)->startOfMonth()->toDateString(), 'minutes_per_day' => 30, 'onboarding_path' => OnboardingPath::BecomeAgent->value, 'reminder_time' => '19:00', 'onboarded_at' => $today->subDays(40)])->save();
        // The full package through her school: every qualifying course and test prep.
        // From her paid order when there is one, so Plan and billing says so (S23.8, B167).
        $order = Order::query()->where('user_id', $sofia->id)->where('status', 'paid')->oldest('id')->first();
        $this->entitlements->grant($sofia, ['learn.qualifying', 'learn.test_prep'], $order === null ? EntitlementSource::Admin : EntitlementSource::Order, $order?->id, 'TX');

        foreach (self::DAYS as $i => $daysAgo) {
            $at = $today->subDays($daysAgo)->setTime(19, 30);
            // From about 55% right in week one to about 85% by now.
            $skill = 0.55 + 0.30 * ($i / (count(self::DAYS) - 1));
            $kind = match ($daysAgo) {
                21 => TestAttempt::DIAGNOSTIC,
                9 => TestAttempt::NATIONAL,
                3 => TestAttempt::SIMULATION,
                default => TestAttempt::DRILL,
            };
            $this->study($sofia, $kind, $at, $skill, $daysAgo);
        }

        $this->lessons($sofia, $today);

        try {
            $this->reports->share($sofia, $today->startOfWeek()->subWeek(), 'school');
            // And this week so far, so Paul sees her current figures (S23.4, B048).
            $this->reports->share($sofia, $today->startOfWeek(), 'school');
        } catch (Throwable $e) {
            report($e);
        }

        try {
            foreach ($this->studio->moments($sofia) as $moment) {
                $this->studio->make($sofia, $moment['milestone']);

                break;
            }
        } catch (Throwable $e) {
            report($e);
        }

        $this->classmates($today);
    }

    private function study(User $user, string $kind, CarbonImmutable $at, float $skill, int $seed): void
    {
        DemoJourneys::at($at->utc(), function () use ($user, $kind, $at, $skill, $seed): void {
            $attempt = $this->tests->start($user, $kind);
            $correct = QuizQuestion::query()->whereIn('id', $attempt->question_ids)->pluck('correct_option', 'id');
            $answers = [];

            foreach ($attempt->question_ids as $n => $id) {
                $right = (($n * 37 + $seed * 11) % 100) / 100 < $skill;
                $option = $correct[$id] ?? 0;
                $key = is_int($option) ? $option : 0;
                $answers[$id] = $right ? $key : ($key + 1) % 4;
            }

            $attempt->forceFill(['answers' => $answers])->save();
            $minutes = match ($kind) {
                TestAttempt::SIMULATION => 150,
                TestAttempt::NATIONAL => 95,
                TestAttempt::DIAGNOSTIC => 42,
                default => 18,
            };
            DemoJourneys::at($at->addMinutes($minutes)->utc(), fn () => $this->tests->submit($attempt->refresh()));
        });

        // Lesson time the same evening.
        $course = Lesson::query()->where('title', '6.2 Agency disclosure')->value('course_id');

        if (is_int($course)) {
            DB::table('seat_time_days')->updateOrInsert(['user_id' => $user->id, 'course_id' => $course, 'day' => $at->toDateString()], ['seconds' => 900 + ($seed % 5) * 300, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function lessons(User $sofia, CarbonImmutable $today): void
    {
        $lessons = Lesson::query()->whereIn('title', ['6.2 Agency disclosure', '6.3 Intermediary and appointed agents'])->get()->keyBy('title');
        $done = $lessons->get('6.2 Agency disclosure');
        $next = $lessons->get('6.3 Intermediary and appointed agents');

        if ($done !== null) {
            LessonProgress::query()->updateOrCreate(['user_id' => $sofia->id, 'lesson_id' => $done->id], ['counted_seconds' => 320, 'required_seconds' => 300, 'position' => 262,
                'checkins' => [], 'last_beat_at' => $today->subDays(2)->setTime(20, 10)->utc(), 'completed_at' => $today->subDays(2)->setTime(20, 10)->utc()]);
        }

        $this->courseProgress($sofia, $done?->course_id, 1, 25, $today->subDay());

        if ($next !== null) {
            // Part way through: the seat time matches the lesson's 3 minutes, so it's not already complete (S23.15, B327).
            LessonProgress::query()->updateOrCreate(['user_id' => $sofia->id, 'lesson_id' => $next->id], ['counted_seconds' => 105, 'required_seconds' => 180, 'position' => 105, // Within the 3-minute video (S23.8, B131).
                'checkins' => [], 'last_beat_at' => $today->subDay()->setTime(20, 40)->utc()]);
        }

        // The percent from the lessons, as the player works it out (S23.8, B135).
        $course = $done === null ? null : Course::query()->find($done->course_id);
        if ($course instanceof Course) {
            app(SeatTime::class)->refreshCourse($sofia, $course);
            CourseProgress::query()->where('user_id', $sofia->id)->where('course_id', $course->id)->update(['updated_at' => $today->subDay()->utc()]);
        }
    }

    /** Where the student is in a course (Learn, and which instructor their questions go to). */
    private function courseProgress(User $student, ?int $courseId, int $lessonsDone, int $percent, CarbonImmutable $at): void
    {
        if ($courseId === null) {
            return;
        }

        $total = Lesson::query()->where('course_id', $courseId)->count();
        CourseProgress::query()->updateOrCreate(['user_id' => $student->id, 'course_id' => $courseId], [
            'counted_seconds' => $lessonsDone * 1320, 'lessons_done' => $lessonsDone, 'lessons_total' => $total, 'percent' => $percent,
        ])->forceFill(['updated_at' => $at->utc()])->saveQuietly();
    }

    /** Sofia's classmates practiced too, and Tyler passed. */
    private function classmates(CarbonImmutable $today): void
    {
        foreach (DemoCast::CLASSMATES as $n => [$name, $city]) {
            $classmate = DemoCast::user($name, DemoCast::LEARNER_DOMAIN);

            if ($classmate === null) {
                continue;
            }

            $classmate->forceFill(['target_state' => 'TX', 'exam_month' => $today->addMonths(2 + $n)->startOfMonth()->toDateString(), 'minutes_per_day' => 20, 'onboarding_path' => OnboardingPath::BecomeAgent->value, 'onboarded_at' => $today->subDays(30)])->save();
            $this->entitlements->grant($classmate, ['learn.qualifying', 'learn.test_prep'], EntitlementSource::Admin, null, 'TX');

            foreach ([16, 11, 6, 2] as $k => $daysAgo) {
                try {
                    $this->study($classmate, $k === 0 ? TestAttempt::DIAGNOSTIC : TestAttempt::DRILL, $today->subDays($daysAgo + $n)->setTime(18, 0), 0.5 + 0.1 * $k + 0.05 * $n, $daysAgo + $n * 7);
                } catch (Throwable $e) {
                    report($e);
                }
            }

            $this->courseProgress($classmate, Lesson::query()->where('title', '6.2 Agency disclosure')->first()?->course_id, $n + 1, 25 * ($n + 1), $today->subDays(3));

            if ($name === 'Tyler Brooks') {
                PassAnnouncement::query()->firstOrCreate(['user_id' => $classmate->id, 'state_code' => 'TX'], ['first_name' => 'Tyler', 'city' => $city,
                    'tip' => 'Do a full simulation every weekend in the last month, and redo every question you miss the next morning.', 'to_group' => true, 'to_school' => true, 'to_state' => true, 'congrats_count' => 4]);
            }
        }
    }
}
