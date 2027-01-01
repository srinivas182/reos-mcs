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

    public static function course(): ?Course
    {
        return Course::query()->where('slug', self::SLUG)->first();
    }

    /**
     * Installs the course for review; `reviewers` become its instructors.
     *
     * @param  list<User>  $reviewers
     */
    public function install(array $reviewers = [], ?User $actor = null): Course
    {
        $outline = self::outline();

        $course = DB::transaction(function () use ($outline, $reviewers, $actor): Course {
            $course = Course::withTrashed()->firstOrNew(['slug' => self::SLUG]);
            $course->fill([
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
            $course->deleted_at = null;
            $course->save();
            $course->forceFill(['builder' => ['language' => 'both', 'presenter' => CourseBuilder::COURSE_LEAD] + ($course->builder ?? [])])->save();
            $course->instructors()->syncWithoutDetaching(array_map(static fn (User $u): int => $u->id, $reviewers));

            $position = 0;
            foreach ($outline['units'] as $u => $unit) {
                $module = CourseModule::query()->firstOrCreate(['course_id' => $course->id, 'title' => $unit['key'].' '.$unit['title']['en']], ['position' => $u + 1]);
                $written = self::written($unit['key']);

                foreach ($unit['lessons'] as $planned) {
                    $position++;
                    $title = $planned['number'].' '.$planned['title']['en'];
                    $script = $written[$planned['number']] ?? null;

                    if ($script !== null) {
                        $this->lessons->add($course, $module, $script, $position, $title, $title, $actor);

                        continue;
                    }

                    // Not written yet: a draft in its place, so the course shows its whole shape to instructors.
                    Lesson::withTrashed()->firstOrCreate(['course_id' => $course->id, 'title' => $title], [
                        'course_module_id' => $module->id, 'position' => $position, 'language' => 'en', 'minutes' => $planned['video'],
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
                $this->pipeline->startRenders($version);
            }
        }

        $this->audit->record('course.exam_prep_installed', 'course', (string) $course->id, ['lessons' => Lesson::query()->where('course_id', $course->id)->count(), 'reviewers' => count($reviewers)], $actor);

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
