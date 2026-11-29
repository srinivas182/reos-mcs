<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** Search and filter the member list, or Member CE (A18.1a). */
final class MembersQueryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:active,suspended,dropped'],
            'ce' => ['nullable', 'string', 'in:done,on_track,behind,overdue,no_licence,not_linked'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ];
    }

    public function text(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->trim()->toString() : null;
    }
}
