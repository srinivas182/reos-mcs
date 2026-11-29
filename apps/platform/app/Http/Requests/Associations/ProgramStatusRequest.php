<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** Open or close a program to new enrolments (A18.1b). */
final class ProgramStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['status' => ['required', 'string', 'in:open,closed']];
    }
}
