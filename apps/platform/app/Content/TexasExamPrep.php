<?php

declare(strict_types=1);

namespace App\Content;

use App\Content\Ai\LessonPipeline;
use App\Content\Builder\CourseBuilder;
use App\Content\Builder\LessonReview;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * RealPod's Texas Sales Agent Exam Prep (S23.19, curriculum v6, approved by
 * Nelle Tatum, course lead, 28 December 2026).
 *
 * Fourteen units in the order of the Pearson VUE outlines (eight national,
 * six Texas), 42 short lessons, studied one hour a night for two weeks plus
 * one full exam simulation (16–18 hours). The outline and each written unit
 * live in `database/data/tx_exam_prep` (generated from the scripts in its
 * `source` folder), in English and Spanish.
 *
 * `install` creates the course (RealPod's own: no school), a module per
 * unit and every lesson. Units whose scripts are written get their lessons,
 * check-ins, questions and flashcards through {@see ScriptedLessons},
 * presented by the course lead's digital twin and waiting for her review;
 * the rest stay drafts until their scripts are written. Installing again
 * adds what is new and leaves lessons already there as they are.
 *
 * @phpstan-import-type Script from ScriptedLessons
 *
 * @phpstan-type Unit array{key: string, portion: string, questions: int, title: array{en: string, es: string}, lessons: list<array{number: string, title: array{en: string, es: string}, video: int}>}
 * @phpstan-type Plan array{nights: list<list<string>>, simulation: string, budget: array{nights_hours: float, simulation_hours: float, total_hours: float}}
 */
final readonly class TexasExamPrep
{
    public const SLUG = 'texas-sales-agent-exam-prep';

    /** What learners will be able to do after the course (S23.23). */
    public const OUTCOMES = [
        'Solve every kind of real estate math on the exam with one method: part, whole and rate.',
        'Explain agency in Texas: the IABS, written buyer agreements under SB 1968, and intermediary practice.',
        'Choose the right TREC form and addendum, and walk through the resale contract\'s deadlines.',
        'Apply the License Act\'s rules on licensing, brokerage, supervision and commissions.',
        'Recognize the national portion\'s property, finance, valuation and contract ideas in Texas deals.',
        'Score 80% or better on a full simulation of both portions before booking the exam.',
    ];

    /** What the Go Deeper library adds (S23.23). */
    public const LIBRARY_OUTCOMES = [
        'Work harder versions of each exam topic, with new worked examples.',
        'Spot the traps exam writers use, and why the wrong answers look right.',
        'Apply each rule to real Texas situations before meeting them on the exam.',
    ];

    /** The optional Go Deeper library: one longer lesson for each core lesson (S23.20). */
    public const LIBRARY_SLUG = 'texas-sales-agent-exam-prep-library';

    public function __construct(private ScriptedLessons $lessons, private LessonPipeline $pipeline, private AuditLogger $audit) {}

    /** @return array{units: list<Unit>, plan: Plan} */
    public static function outline(): array
    {
        /** @var array{units: list<Unit>, plan: Plan} */
        return self::read('outline');
    }

    /**
     * The written lessons of a unit, keyed by lesson number (N8.1 …), or none yet.
     *
     * @return array<string, Script>
     */
    public static function written(string $unit): array
    {
        $path = database_path('data/tx_exam_prep/'.strtolower($unit).'.json');

        if (! is_file($path)) {
            return [];
        }

        /** @var array{lessons: list<Script>} $data */
        $data = self::read(strtolower($unit));
        $lessons = [];
        foreach ($data['lessons'] as $lesson) {
            $lessons[$lesson['number'] ?? $lesson['key']] = $lesson;
        }

        return $lessons;
    }

    /**
     * The library's written deep dives for a unit, keyed by the core lesson they go with (N8.1 …).
     *
     * @return array<string, Script>
     */
    public static function deep(string $unit): array
    {
        $path = database_path('data/tx_exam_prep/deep/'.strtolower($unit).'.json');

        if (! is_file($path)) {
            return [];
        }

        /** @var array{lessons: list<Script>} $data */
        $data = self::read('deep/'.strtolower($unit));
        $lessons = [];
        foreach ($data['lessons'] as $lesson) {
            $lessons[$lesson['number'] ?? $lesson['key']] = $lesson;
        }

        return $lessons;
    }

    public static function course(): ?Course
    {
        return Course::query()->where('slug', self::SLUG)->first();
    }

    public static function library(): ?Course
    {
        return Course::query()->where('slug', self::LIBRARY_SLUG)->first();
    }

    /**
     * The published lesson that goes with this one in the other course: a
     * core lesson's deep dive, or a deep dive's core lesson (S23.20). Both
     * titles start with the lesson number (N8.1 …).
     *
     * @return array{id: int, title: string, minutes: int|null, kind: 'deeper'|'core'}|null
     */
    public static function companion(Lesson $lesson): ?array
    {
        $slug = $lesson->course->slug;
        if ($slug !== self::SLUG && $slug !== self::LIBRARY_SLUG) {
            return null;
        }

        $number = strtok($lesson->title, ' ');
        $other = Lesson::query()->learnable()
            ->whereHas('course', static fn ($course) => $course->where('slug', $slug === self::SLUG ? self::LIBRARY_SLUG : self::SLUG)->where('status', CourseStatus::Live))
            ->where('title', 'like', $number.' %')
            ->orderBy('position')
            ->first(['id', 'title', 'minutes']);

        return $other === null ? null : ['id' => $other->id, 'title' => $other->title, 'minutes' => $other->minutes, 'kind' => $slug === self::SLUG ? 'deeper' : 'core'];
    }

    /**
     * Installs the course for review; `reviewers` become its instructors.
     *
     * @param  list<User>  $reviewers
     */
    public function install(array $reviewers = [], ?User $actor = null): Course
    {
        return $this->put(false, $reviewers, $actor);
    }

    /**
     * Installs the Go Deeper library the same way (S23.20): the same 14
     * units, a deep dive for each core lesson, written ones for review and
     * the rest as drafts. It sits outside the two-week plan.
     *
     * @param  list<User>  $reviewers
     */
    public function installLibrary(array $reviewers = [], ?User $actor = null): Course
    {
        return $this->put(true, $reviewers, $actor);
    }

    /** @param  list<User>  $reviewers */
    private function put(bool $library, array $reviewers, ?User $actor): Course
    {
        $outline = self::outline();

        $course = DB::transaction(function () use ($library, $outline, $reviewers, $actor): Course {
            $written = [];
            foreach ($outline['units'] as $unit) {
                $written[$unit['key']] = $library ? self::deep($unit['key']) : self::written($unit['key']);
            }
            $minutes = array_sum(array_map(static fn (array $script): int => ScriptedLessons::minutes($script), array_merge(...array_values(array_map('array_values', $written)))));

            $course = Course::withTrashed()->firstOrNew(['slug' => $library ? self::LIBRARY_SLUG : self::SLUG]);
            $course->fill($library ? [
                'organisation_id' => null,
                'title' => 'Texas Exam Prep: Go Deeper Library',
                'type' => CourseType::TestPrep,
                'description' => 'Optional deep dives for RealPod\'s Texas exam prep, with Nelle Tatum, course lead. Every core lesson has a longer lesson here with more worked examples, common exam traps, Texas situations and harder practice. Open one from the "Go deeper" card when a topic needs more time, then go back to tonight\'s plan. Every lesson in English and Spanish.',
                'states' => ['TX'],
                'hours' => round($minutes / 60, 1),
            ] : [
                'organisation_id' => null,
                'title' => 'Texas Sales Agent Exam Prep',
                'type' => CourseType::TestPrep,
                'description' => 'RealPod\'s exam prep for the Texas sales agent exam, taught by Nelle Tatum, course lead: 14 units in the order of the Pearson VUE outlines, 42 short lessons with the 2026 Texas rules (SB 1968), one hour a night for two weeks, then a full exam simulation. Every lesson in English and Spanish.',
                'states' => ['TX'],
                'hours' => $outline['plan']['budget']['total_hours'],
            ]);
            if (! $course->exists) {
                $course->status = CourseStatus::Draft;
            }
            // What learners will be able to do (the course studio's Outcomes tab); the course lead edits them there.
            if (($course->outcomes ?? []) === []) {
                $course->outcomes = $library ? self::LIBRARY_OUTCOMES : self::OUTCOMES;
            }
            $course->deleted_at = null;
            $course->save();
            $course->forceFill(['builder' => ['language' => 'both', 'presenter' => CourseBuilder::COURSE_LEAD] + ($course->builder ?? [])])->save();
            $course->instructors()->syncWithoutDetaching(array_map(static fn (User $u): int => $u->id, $reviewers));

            $position = 0;
            foreach ($outline['units'] as $u => $unit) {
                $module = CourseModule::query()->firstOrCreate(['course_id' => $course->id, 'title' => $unit['key'].' '.$unit['title']['en']], ['position' => $u + 1]);

                foreach ($unit['lessons'] as $planned) {
                    $position++;
                    $draft = $planned['number'].' '.($library ? 'Deep dive: ' : '').$planned['title']['en'];
                    $script = $written[$unit['key']][$planned['number']] ?? null;

                    if ($script !== null) {
                        // Its draft placeholder, if the script was written after the course was installed.
                        Lesson::query()->where('course_id', $course->id)->where('title', $draft)
                            ->where('review_status', LessonReview::Draft->value)->whereDoesntHave('versions')->forceDelete();
                        $title = $library ? $planned['number'].' '.$script['title']['en'] : $draft;
                        $this->lessons->add($course, $module, $script, $position, $title, $title, $actor);

                        continue;
                    }

                    // Not written yet: a draft in its place, so the course shows its whole shape to instructors.
                    Lesson::withTrashed()->firstOrCreate(['course_id' => $course->id, 'title' => $draft], [
                        'course_module_id' => $module->id, 'position' => $position, 'language' => 'en', 'minutes' => $planned['video'] * ($library ? 2 : 1),
                        'body' => '# '.$planned['title']['en']."\nThe script for this lesson is being written. The course lead reviews it line by line before its video is made.",
                        'review_status' => LessonReview::Draft,
                    ]);
                }
            }

            return $course;
        });

        foreach (Lesson::query()->where('course_id', $course->id)->with('versions')->get() as $lesson) {
            $version = $lesson->versions->sortByDesc('version')->first();

            if ($version !== null && $version->status === LessonVersion::RENDERING && $version->renders()->doesntExist()) {
                // Installing never pays for video: cached videos come back, the rest wait for the course studio (S23.23).
                $this->pipeline->startRenders($version, pay: false);
            }
        }

        $this->audit->record('course.exam_prep_installed', 'course', (string) $course->id, ['lessons' => Lesson::query()->where('course_id', $course->id)->count(), 'reviewers' => count($reviewers), 'library' => $library], $actor);

        return $course;
    }

    /** @return array<mixed> */
    private static function read(string $name): array
    {
        $json = file_get_contents(database_path('data/tx_exam_prep/'.$name.'.json'));
        $data = is_string($json) ? json_decode($json, true) : null;

        return is_array($data) ? $data : throw new RuntimeException('The exam prep file '.$name.'.json could not be read.');
    }
}
