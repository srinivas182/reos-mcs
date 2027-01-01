<?php

declare(strict_types=1);

namespace App\Teaching;

use App\Content\Builder\LessonReview;
use App\Enums\QuizTopic;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Models\KbPassage;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\TestAttempt;
use App\Models\User;
use App\Notifications\InstructorNudge;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * What an instructor sees about the students in their courses (A18.3, ADR 0091).
 *
 * - **Students:** everyone with progress in a course the instructor teaches,
 *   with their progress, when they were last active, their practice average
 *   over 30 days, and whether they're at risk (no activity for 7 days on an
 *   unfinished course, or a practice average under 70%, TREC's pass mark).
 * - **Insights:** the topics and questions those students missed most in
 *   the last 30 days, across practice tests and quizzes, scored answers only,
 *   with the lesson to review from the instructor's own courses.
 * - **Nudges:** a note to the students who missed a topic, with the lesson
 *   to review; one per topic a week, audited on the course's school.
 *
 * @phpstan-type StudentRow array{id: int, name: string, courses: list<array{id: int, title: string, percent: int, completed: bool}>, last_active: string|null, practice: int|null, at_risk: bool, reasons: list<'inactive'|'low_practice'>}
 * @phpstan-type TopicRow array{topic: string, missed: int, answered: int, students: int, lesson: array{id: int, title: string}|null}
 * @phpstan-type QuestionRow array{id: int, topic: string, question: string, missed: int, answered: int}
 */
final readonly class InstructorInsights
{
    /** Days without activity before an unfinished student is at risk. */
    public const INACTIVE_DAYS = 7;

    /** A practice average under TREC's 70% pass mark (22 TAC §535.65(h)) puts a student at risk. */
    public const PASS_PERCENT = 70;

    public const WINDOW_DAYS = 30;

    public function __construct(private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return Collection<int, Course> The courses the instructor teaches. */
    public function courses(User $instructor): Collection
    {
        return Course::query()->whereIn('id', DB::table('course_instructors')->where('user_id', $instructor->id)->select('course_id'))->orderBy('title')->get();
    }

    /** @return list<int> Students with progress in the instructor's courses. */
    public function studentIds(User $instructor): array
    {
        return array_values(array_unique(CourseProgress::query()->whereIn('course_id', $this->courses($instructor)->pluck('id'))
            ->get(['user_id'])->map(static fn (CourseProgress $p): int => $p->user_id)->all()));
    }

    /** @return list<StudentRow> At risk first, then the longest inactive. */
    public function students(User $instructor, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $courses = $this->courses($instructor)->keyBy('id');
        $progress = CourseProgress::query()->whereIn('course_id', $courses->keys())->get()->groupBy('user_id');
        $ids = $progress->keys()->map(static fn ($id): int => (int) $id)->all();
        $users = User::query()->whereIn('id', $ids)->get(['id', 'name'])->keyBy('id');
        $lessonIds = Lesson::query()->whereIn('course_id', $courses->keys())->pluck('id');
        $beats = LessonProgress::query()->whereIn('user_id', $ids)->whereIn('lesson_id', $lessonIds)->groupBy('user_id')
            ->selectRaw('user_id, max(coalesce(last_beat_at, updated_at)) as at')->pluck('at', 'user_id');
        $tests = TestAttempt::query()->whereIn('user_id', $ids)->whereNotNull('submitted_at')->where('submitted_at', '>=', $now->subDays(self::WINDOW_DAYS))
            ->get(['user_id', 'correct', 'total', 'submitted_at'])->groupBy('user_id');
        $rows = [];

        foreach ($progress as $userId => $mine) {
            $user = $users->get($userId);

            if (! $user instanceof User) {
                continue;
            }

            $attempts = $tests->get($userId, collect());
            [$correct, $total, $times] = [0, 0, []];
            foreach ($attempts as $attempt) {
                if ($attempt->total > 0 && $attempt->correct !== null) {
                    [$correct, $total] = [$correct + $attempt->correct, $total + $attempt->total];
                }
                if ($attempt->submitted_at !== null) {
                    $times[] = $attempt->submitted_at->toImmutable();
                }
            }
            foreach ($mine as $p) {
                if ($p->updated_at !== null) {
                    $times[] = $p->updated_at->toImmutable();
                }
            }
            $beat = $beats->get($userId);
            if (is_string($beat)) {
                $times[] = CarbonImmutable::parse($beat);
            }
            $practice = $total === 0 ? null : (int) round(100 * $correct / $total);
            $last = $times === [] ? null : max($times);
            $unfinished = $mine->contains(static fn (CourseProgress $p): bool => $p->completed_at === null);
            $reasons = [];

            if ($unfinished && ($last === null || $last->lessThan($now->subDays(self::INACTIVE_DAYS)))) {
                $reasons[] = 'inactive';
            }
            if ($practice !== null && $practice < self::PASS_PERCENT) {
                $reasons[] = 'low_practice';
            }

            $rows[] = [
                'id' => $user->id,
                'name' => $user->name ?? '',
                'courses' => array_values($mine->map(static fn (CourseProgress $p): array => [
                    'id' => $p->course_id, 'title' => (string) $courses->get($p->course_id)?->title, 'percent' => $p->percent, 'completed' => $p->completed_at !== null,
                ])->sortBy('title')->values()->all()),
                'last_active' => $last?->toIso8601String(),
                'practice' => $practice,
                'at_risk' => $reasons !== [],
                'reasons' => $reasons,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => [$b['at_risk'], $a['last_active'] ?? '', $a['name']] <=> [$a['at_risk'], $b['last_active'] ?? '', $b['name']]);

        return $rows;
    }

    /**
     * Most-missed topics and questions across the instructor's students.
     *
     * @return array{students: int, answers: int, topics: list<TopicRow>, questions: list<QuestionRow>, lessons: list<array{id: int, title: string, course: string}>}
     */
    public function insights(User $instructor, string $locale = 'en', ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $ids = $this->studentIds($instructor);
        $answers = $this->answers($ids, $now);
        $questions = QuizQuestion::query()->whereIn('id', array_unique(array_column($answers, 'question')))->get()->keyBy('id');
        $lessons = $this->lessons($instructor);
        $topics = [];
        $byQuestion = [];

        foreach ($answers as $answer) {
            $question = $questions->get($answer['question']);

            if (! $question instanceof QuizQuestion) {
                continue;
            }

            $key = $question->topic->value;
            $topics[$key] ??= ['topic' => $key, 'missed' => 0, 'answered' => 0, 'who' => []];
            $topics[$key]['answered']++;
            $byQuestion[$question->id] ??= ['missed' => 0, 'answered' => 0];
            $byQuestion[$question->id]['answered']++;

            if (! $answer['correct']) {
                $topics[$key]['missed']++;
                $topics[$key]['who'][$answer['user']] = true;
                $byQuestion[$question->id]['missed']++;
            }
        }

        $topics = array_filter($topics, static fn (array $t): bool => $t['missed'] > 0);
        uasort($topics, static fn (array $a, array $b): int => [$b['missed'] / $b['answered'], $b['missed'], $a['topic']] <=> [$a['missed'] / $a['answered'], $a['missed'], $b['topic']]);
        $byQuestion = array_filter($byQuestion, static fn (array $q): bool => $q['missed'] > 0);
        uksort($byQuestion, static fn (int $a, int $b): int => [$byQuestion[$b]['missed'], $a] <=> [$byQuestion[$a]['missed'], $b]);

        // A topic's lesson comes from the courses these students take, so pre-license
        // students aren't pointed to a CE course (S23.13, B291).
        $taken = CourseProgress::query()->whereIn('user_id', $ids)->distinct()->pluck('course_id')->all();
        $theirs = $lessons->whereIn('course_id', $taken);
        $theirs = $theirs->isEmpty() ? $lessons : $theirs;

        $topicRows = [];
        foreach ($topics as $key => $t) {
            $topicRows[] = [
                'topic' => $key, 'missed' => $t['missed'], 'answered' => $t['answered'], 'students' => count($t['who']),
                'lesson' => $this->lessonFor($key, array_keys($byQuestion), $questions, $theirs),
            ];
        }

        $questionRows = [];
        foreach (array_slice($byQuestion, 0, 5, true) as $id => $q) {
            $question = $questions->get($id);
            if ($question instanceof QuizQuestion) {
                $questionRows[] = ['id' => $id, 'topic' => $question->topic->value, 'question' => $question->in($locale)['question'], 'missed' => $q['missed'], 'answered' => $q['answered']];
            }
        }

        return [
            'students' => count($ids),
            'answers' => count($answers),
            'topics' => $topicRows,
            'questions' => $questionRows,
            'lessons' => array_values($lessons->map(static fn (Lesson $l): array => ['id' => $l->id, 'title' => $l->title, 'course' => $l->course->title])->all()),
        ];
    }

    /**
     * Nudge the students who missed a topic, with the lesson to review.
     *
     * @return array{sent: int}
     *
     * @throws ValidationException
     */
    public function nudge(User $instructor, QuizTopic $topic, ?int $lessonId, ?string $note, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();
        $lesson = $lessonId === null ? null : $this->lessons($instructor)->firstWhere('id', $lessonId);

        if ($lessonId !== null && ! $lesson instanceof Lesson) {
            throw ValidationException::withMessages(['lesson_id' => __('teaching.errors.lesson')]);
        }

        $answers = $this->answers($this->studentIds($instructor), $now);
        $inTopic = QuizQuestion::query()->whereIn('id', array_unique(array_column($answers, 'question')))->where('topic', $topic->value)->pluck('id')->flip();
        $who = array_values(array_unique(array_map(static fn (array $a): int => $a['user'], array_filter($answers, static fn (array $a): bool => ! $a['correct'] && $inTopic->has($a['question'])))));

        if ($who === []) {
            throw ValidationException::withMessages(['topic' => __('teaching.errors.nobody')]);
        }
        if (! Cache::add("teaching:nudge:{$instructor->id}:{$topic->value}", true, $now->addDays(7))) {
            throw ValidationException::withMessages(['topic' => __('teaching.errors.thisWeek')]);
        }

        $students = User::query()->whereIn('id', $who)->get();
        Notification::send($students, new InstructorNudge($instructor->name ?? '', $topic->value, $lesson?->id, $lesson?->title, $note));
        $school = $lesson?->course->organisation_id ?? $this->courses($instructor)->first()?->organisation_id;
        $this->tenancy->asPlatform(fn () => $this->audit->record('teaching.nudged', 'user', (string) $instructor->id, ['topic' => $topic->value, 'lesson' => $lesson?->id, 'students' => count($who)], $instructor, $school));

        return ['sent' => count($who)];
    }

    /**
     * Scored answers in the window: practice tests (pretest items left out) and quizzes.
     *
     * @param  list<int>  $ids
     * @return list<array{user: int, question: int, correct: bool}>
     */
    private function answers(array $ids, CarbonImmutable $now): array
    {
        if ($ids === []) {
            return [];
        }

        $since = $now->subDays(self::WINDOW_DAYS);
        $tests = TestAttempt::query()->whereIn('user_id', $ids)->whereNotNull('submitted_at')->where('submitted_at', '>=', $since)->get(['user_id', 'question_ids', 'answers', 'unscored']);
        $keys = QuizQuestion::query()->whereIn('id', $tests->flatMap(static fn (TestAttempt $a): array => $a->question_ids)->unique()->values())->pluck('correct_option', 'id');
        $out = [];

        foreach ($tests as $attempt) {
            $unscored = array_flip($attempt->unscored ?? []);
            foreach ($attempt->question_ids as $id) {
                $choice = $attempt->answers[$id] ?? null;
                if (isset($unscored[$id]) || $choice === null || ! $keys->has($id)) {
                    continue;
                }
                $out[] = ['user' => $attempt->user_id, 'question' => $id, 'correct' => $choice === $keys[$id]];
            }
        }

        foreach (QuizAttempt::query()->whereIn('user_id', $ids)->where('completed_at', '>=', $since)->get(['user_id', 'answers']) as $attempt) {
            foreach ($attempt->answers as $answer) {
                $out[] = ['user' => $attempt->user_id, 'question' => $answer['question_id'], 'correct' => $answer['correct']];
            }
        }

        return $out;
    }

    /** @return Collection<int, Lesson> Lessons students can open in the instructor's courses. */
    private function lessons(User $instructor): Collection
    {
        return Lesson::query()->whereIn('course_id', $this->courses($instructor)->pluck('id'))
            ->where(static fn ($q) => $q->whereNull('review_status')->orWhere('review_status', LessonReview::Approved->value))
            ->with('course:id,title,organisation_id')->orderBy('course_id')->orderBy('position')->get();
    }

    /** Words that show a lesson teaches the topic (S23.6, B071). */
    private const TERMS = [
        'agency' => ['agency', 'intermediary', 'fiduciary', 'represent', 'disclosure'],
        'contracts' => ['contract', 'option period', 'earnest money', 'addendum', 'promulgated'],
        'math' => ['calculat', 'commission', 'proration', 'square feet', 'percent', 'formula'],
        'ownership' => ['ownership', 'deed', 'title', 'estate', 'easement'],
        'finance' => ['loan', 'mortgage', 'financ', 'interest rate', 'lender'],
        'state_rules' => ['trec', 'license', 'rule', 'texas'],
    ];

    /**
     * The lesson behind the topic's most-missed question, when it's one of the instructor's.
     *
     * @param  list<int>  $ranked  Question ids, most missed first
     * @param  Collection<int, QuizQuestion>  $questions
     * @param  Collection<int, Lesson>  $lessons
     * @return array{id: int, title: string}|null
     */
    private function lessonFor(string $topic, array $ranked, Collection $questions, Collection $lessons): ?array
    {
        $candidates = collect($ranked)->map(static fn (int $id): ?QuizQuestion => $questions->get($id))
            ->filter(static fn (?QuizQuestion $q): bool => $q instanceof QuizQuestion && $q->topic->value === $topic && $q->review_item_id !== null);
        // One query for every candidate's lesson, not one per question (query budget, S23.19).
        /** @var array<int, int|string|null> $lessonOf */
        $lessonOf = $candidates->isEmpty() ? [] : DB::table('review_items')
            ->whereIn('id', $candidates->pluck('review_item_id')->all())->pluck('lesson_id', 'id')->all();

        foreach ($candidates as $question) {
            /** @var QuizQuestion $question */
            $lesson = $lessons->firstWhere('id', $lessonOf[(int) $question->review_item_id] ?? null);
            if ($lesson instanceof Lesson) {
                return ['id' => $lesson->id, 'title' => $lesson->title];
            }
        }

        // The most-missed question's own lesson, when one of these courses' lessons is named
        // for what it asks: Texas rules' intermediary question is 6.3 (S23.15, B352).
        $top = collect($ranked)->map(static fn (int $id): ?QuizQuestion => $questions->get($id))
            ->first(static fn (?QuizQuestion $q): bool => $q instanceof QuizQuestion && $q->topic->value === $topic);

        if ($top instanceof QuizQuestion) {
            // A lesson whose title names what the question asks about ("intermediary").
            $asked = mb_strtolower($top->in('en')['question']);
            // A word that belongs to another topic ("disclosure" for a finance question) doesn't count.
            // Texas rules touch every topic, so for them only the broad words don't count ("agency",
            // "disclosure"); a specific one such as "intermediary" does.
            $others = $topic === 'state_rules'
                ? ['agency', 'contract', 'financ', 'ownership', 'disclosure', 'mortgage', 'commission']
                : array_merge(...array_values(array_diff_key(self::TERMS, [$topic => true])));
            $named = $lessons->map(static function (Lesson $lesson) use ($asked, $others): array {
                $words = array_filter(preg_split('/[^\p{L}]+/u', mb_strtolower($lesson->title)) ?: [], static fn (string $w): bool => mb_strlen($w) >= 6
                    && array_filter($others, static fn (string $term): bool => str_starts_with($w, $term) || str_starts_with($term, $w)) === []);

                return [$lesson, count(array_filter($words, static fn (string $w): bool => str_contains($asked, $w)))];
            })->filter(static fn (array $row): bool => $row[1] > 0)->sortByDesc(static fn (array $row): int => $row[1])->first();

            if ($named !== null) {
                return ['id' => $named[0]->id, 'title' => $named[0]->title];
            }
        }

        // Questions from the starter bank aren't written from a lesson: the instructor's own lesson that covers
        // the topic most, by its title and text. None when no lesson covers it, rather than a loose match
        // (S23.4 B071; S23.6: Contracts and math no longer point to the agency lesson).
        // Each lesson's English text, in one read.
        $texts = KbPassage::query()->whereIn('lesson_id', $lessons->pluck('id'))->where('language', 'en')->orderBy('position')->get(['lesson_id', 'content'])
            ->groupBy('lesson_id')->map(static fn ($rows): string => mb_strtolower($rows->pluck('content')->implode(' ')));
        $best = null;
        $bestScore = 0;

        foreach ($lessons as $lesson) {
            $title = mb_strtolower($lesson->title);
            $text = (string) ($texts->get($lesson->id) ?? '');
            $scores = [];

            foreach (self::TERMS + [$topic => [str_replace('_', ' ', $topic)]] as $key => $terms) {
                $scores[$key] = 0;
                foreach ($terms as $term) {
                    $scores[$key] += 5 * substr_count($title, $term) + substr_count($text, $term);
                }
            }

            $score = $scores[$topic];

            // Only a lesson that is mostly about this topic: an agency lesson
            // that mentions a contract once never stands in for Contracts (S23.11, B071).
            $others = $scores;
            unset($others[$topic]);

            // Strictly more about this topic than any other, and named for it in its
            // title, so an addenda lesson that mentions financing isn't the Finance
            // lesson (S23.13, B071).
            $named = array_filter(self::TERMS[$topic] ?? [str_replace('_', ' ', $topic)], static fn (string $term): bool => str_contains($title, $term)) !== [];

            if ($named && $score > $bestScore && ($others === [] || $score > max($others))) {
                [$best, $bestScore] = [$lesson, $score];
            }
        }

        if ($best instanceof Lesson && $bestScore >= 3) {
            return ['id' => $best->id, 'title' => $best->title];
        }

        return null;
    }
}
