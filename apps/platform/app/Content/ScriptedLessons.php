<?php

declare(strict_types=1);

namespace App\Content;

use App\Content\Builder\CourseBuilder;
use App\Content\Builder\LessonReview;
use App\Content\Builder\SourceRole;
use App\Content\Review\ContentChecks;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Content\LessonFiles;

/**
 * Lessons RealPod writes itself, script by script, in English and Spanish
 * (Exam success, A9.2f; Texas exam prep, S23.19).
 *
 * Each script becomes a module source, a lesson and a version whose lines
 * are the script line by line, with the legal-line checks run in both
 * languages. Its check-ins, questions and flashcards wait for review. Clean
 * lessons go to the avatar vendor; nothing reaches learners until a
 * reviewer approves and publishes the lesson (screen 44).
 *
 * @phpstan-type Bilingual array{en: string, es: string}
 * @phpstan-type Question array{topic: string, correct: int, source?: string, en: array{prompt: string, options: list<string>, explanation: string}, es: array{prompt: string, options: list<string>, explanation: string}}
 * @phpstan-type Script array{key: string, number?: string, title: Bilingual, sections: list<array{heading: Bilingual, lines: list<Bilingual>}>, questions: list<Question>, checkins?: list<array{after_line: int, prompt: Bilingual}>, flashcards?: list<array{front: Bilingual, back: Bilingual}>}
 */
final readonly class ScriptedLessons
{
    /** Speaking pace for a lesson's length, as in the course builder. */
    public const WORDS_PER_MINUTE = 130;

    public function __construct(private CourseBuilder $builder) {}

    /**
     * The script as the lesson's text, by heading (read on screen and searched once published).
     *
     * @param  Script  $script
     */
    public static function body(array $script, string $language = 'en'): string
    {
        $parts = [];
        foreach ($script['sections'] as $section) {
            $parts[] = '# '.$section['heading'][$language]."\n".implode(' ', array_column($section['lines'], $language));
        }

        return implode("\n\n", $parts);
    }

    /** @param  Script  $script */
    public static function minutes(array $script): int
    {
        return max(1, (int) ceil(str_word_count(self::body($script)) / self::WORDS_PER_MINUTE));
    }

    /**
     * Adds the lesson, or leaves the one already there as it is.
     *
     * @param  Script  $script
     */
    public function add(Course $course, CourseModule $module, array $script, int $position, string $title, string $source, ?User $actor): ?Lesson
    {
        $text = self::body($script);
        $path = 'platform/courses/'.$course->id.'/sources/'.$script['key'].'.md';
        LessonFiles::disk()->put($path, $text);
        $module->sources()->updateOrCreate(['original_name' => $source.'.md'], [
            'role' => SourceRole::Script, 'kind' => MediaKind::Document, 'path' => $path, 'mime' => 'text/markdown', 'size' => strlen($text),
            'status' => MediaStatus::Ready, 'scanned_at' => now(), 'transcript' => $text, 'position' => $position, 'words' => str_word_count($text),
            'sections' => [['page' => null, 'text' => $text]], 'created_by' => $actor?->id,
        ]);

        if (Lesson::withTrashed()->where('course_id', $course->id)->where('title', $title)->exists()) {
            return null;
        }

        $lesson = Lesson::query()->create([
            'course_id' => $course->id, 'course_module_id' => $module->id, 'title' => $title, 'position' => $position,
            'language' => 'en', 'body' => $text, 'minutes' => self::minutes($script), 'review_status' => LessonReview::InReview,
        ]);

        $approved = $course->missingApprovals() === [] && $course->approvalNumbers() !== [];
        $lines = [];
        $flags = [];
        foreach ($script['sections'] as $section) {
            foreach ($section['lines'] as $line) {
                $i = count($lines);
                $lines[] = ['n' => $i, 'en' => $line['en'], 'es' => $line['es'], 'source' => $source, 'page' => null];

                foreach (['en', 'es'] as $language) {
                    foreach (ContentChecks::rulesBrokenBy($line[$language], $approved) as $rule) {
                        $flags[] = ['line' => $i, 'rule' => $rule, 'language' => $language];
                    }
                }
            }
        }

        $settings = $this->builder->settings($course);
        $version = LessonVersion::query()->create([
            'lesson_id' => $lesson->id, 'version' => 1, 'sources' => [['source' => $source, 'page' => null, 'text' => $text]],
            'presenter' => $settings['presenter'], 'vendor' => $settings['vendor'], 'created_by' => $actor?->id, 'status' => LessonVersion::DRAFTING,
        ]);
        $version->forceFill([
            'lines' => $lines, 'flags' => $flags, 'credits' => 0, 'review_state' => 'in_review',
            'status' => $flags === [] ? LessonVersion::RENDERING : LessonVersion::FLAGGED,
        ])->save();
        $lesson->forceFill(['review_status' => $flags === [] ? LessonReview::Generating : LessonReview::InReview])->save();

        $item = static fn (string $kind, array $fields): ReviewItem => ReviewItem::query()->create([
            'lesson_id' => $lesson->id, 'lesson_version_id' => $version->id, 'kind' => $kind, 'status' => ReviewItem::TO_REVIEW, ...$fields,
        ]);

        foreach ($script['checkins'] ?? [] as $checkin) {
            $item('checkin', ['after_line' => $checkin['after_line'], 'topic' => null, 'content' => ['en' => ['prompt' => $checkin['prompt']['en']], 'es' => ['prompt' => $checkin['prompt']['es']]]]);
        }

        foreach ($script['questions'] as $question) {
            $item('question', [
                'after_line' => null, 'topic' => $question['topic'], 'difficulty' => 'medium', 'portion' => $question['topic'] === 'state_rules' ? 'state' : 'national',
                'content' => ['en' => $question['en'], 'es' => $question['es'], 'correct' => $question['correct'], 'source' => $question['source'] ?? $source, 'page' => null],
            ]);
        }

        foreach ($script['flashcards'] ?? [] as $card) {
            $item('flashcard', ['after_line' => null, 'topic' => null, 'content' => [
                'en' => ['front' => $card['front']['en'], 'back' => $card['back']['en']],
                'es' => ['front' => $card['front']['es'], 'back' => $card['back']['es']],
                'source' => $source, 'page' => null,
            ]]);
        }

        return $lesson;
    }
}
