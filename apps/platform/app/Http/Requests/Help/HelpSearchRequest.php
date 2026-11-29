<?php

declare(strict_types=1);

namespace App\Http\Requests\Help;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** Searching the help centre (B20.2a). */
final class HelpSearchRequest extends FormRequest
{
    /** @return array<string, array<int, ValidationRule|string>> */
    public function rules(): array
    {
        return [
            /** Words to look for in the articles' titles, summaries and text. */
            'q' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function search(): string
    {
        return trim($this->string('q')->toString());
    }
}
