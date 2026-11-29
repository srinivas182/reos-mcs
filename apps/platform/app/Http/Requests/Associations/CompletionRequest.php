<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** Mark a member's program completed, or not (A18.1b). */
final class CompletionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['user_id' => ['required', 'integer'], 'completed' => ['required', 'boolean']];
    }
}
