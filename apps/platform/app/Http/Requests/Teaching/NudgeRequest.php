<?php

declare(strict_types=1);

namespace App\Http\Requests\Teaching;

use App\Enums\QuizTopic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A nudge to the students who missed a topic (A18.3). */
final class NudgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('learning.teach') === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'topic' => ['required', 'string', Rule::enum(QuizTopic::class)],
            // A lesson from one of the instructor's courses.
            'lesson_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function topic(): QuizTopic
    {
        return QuizTopic::from($this->string('topic')->toString());
    }

    public function lessonId(): ?int
    {
        return $this->filled('lesson_id') ? $this->integer('lesson_id') : null;
    }

    public function note(): ?string
    {
        return $this->filled('note') ? $this->string('note')->trim()->toString() : null;
    }
}
