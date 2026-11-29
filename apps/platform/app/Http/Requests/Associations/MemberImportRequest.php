<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** A CSV export from the membership system (A18.1a), up to 20 MB. */
final class MemberImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'mimes:csv,txt', 'max:20480']];
    }
}
