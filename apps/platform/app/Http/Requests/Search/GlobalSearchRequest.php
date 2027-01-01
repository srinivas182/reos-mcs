<?php

declare(strict_types=1);

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;

/** The top bar's global search (S23.24): what was typed. */
final class GlobalSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['q' => ['required', 'string', 'min:2', 'max:80']];
    }

    public function term(): string
    {
        return $this->string('q')->trim()->toString();
    }
}
