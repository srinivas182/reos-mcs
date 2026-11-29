<?php

declare(strict_types=1);

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;

/** A rejected completion's corrected TREC licence number (A18.2); empty clears it. */
final class LicenceFixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['licence_number' => ['nullable', 'string', 'regex:/^\D*\d{6,7}\D*$/', 'max:20']];
    }
}
