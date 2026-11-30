<?php

declare(strict_types=1);

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;

/** One instructor's own share of paid sessions (C21.7), or null for the school's default. */
final class InstructorShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['percent' => ['present', 'nullable', 'integer', 'min:50', 'max:100']];
    }

    public function percent(): ?int
    {
        return $this->input('percent') === null ? null : $this->integer('percent');
    }
}
