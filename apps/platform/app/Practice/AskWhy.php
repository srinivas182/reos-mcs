<?php

declare(strict_types=1);

namespace App\Practice;

use App\Content\Learning\Learning;
use App\Models\Lesson;
use App\Models\QuizQuestion;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Ask why (answer review, candidate screen 45; A9.2e): opens Ask the
 * instructor in the lesson that teaches a question, at the right second,
 * with the question already asked: why is this the right answer? The
 * lesson is the one the question came from, else the passage course search
 * finds for it; only lessons the candidate can open.
 */
final readonly class AskWhy
{
    public function __construct(private Learning $learning, private Tests $tests) {}

    /** @return array{lesson_id: int, seconds: int|null, question: string}|null */
    public function for(User $user, TestAttempt $attempt, int $questionId, string $language): ?array
    {
        $question = in_array($questionId, $attempt->question_ids, true) ? QuizQuestion::query()->find($questionId) : null;

        if ($question === null) {
            return null;
        }

        $lessonId = $question->review_item_id === null ? null : DB::table('review_items')->where('id', $question->review_item_id)->value('lesson_id');
        $seconds = null;

        // The same lesson the results page links, or none: never a lesson that
        // only shares a common word (S23.13, B148).
        if (! is_numeric($lessonId)) {
            $found = $this->tests->lessonFor($question, $question->in('en')['question'], $attempt->state_code, 'en');
            $lessonId = $found['id'] ?? null;
            $seconds = $found['seconds'] ?? null;
        }

        $lesson = is_numeric($lessonId) ? $this->learning->find($user, (int) $lessonId) : null;

        if (! $lesson instanceof Lesson || ! $this->learning->canOpen($user, $lesson)) {
            return null;
        }

        $text = $question->in($language);

        return [
            'lesson_id' => $lesson->id,
            'seconds' => $seconds,
            'question' => mb_substr(__('practice.results.whyQuestion', ['answer' => $text['options'][$question->correct_option] ?? '', 'question' => $text['question']], $language), 0, 400),
        ];
    }
}
