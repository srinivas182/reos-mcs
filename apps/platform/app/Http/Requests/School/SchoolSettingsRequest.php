<?php

declare(strict_types=1);

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;

/** A school's settings (A18.2). */
final class SchoolSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'trec_provider_number' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'contact_email' => ['nullable', 'email', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-. ]+$/'],
            'ce_authority' => ['required', 'boolean'],
            'instructor_share' => ['required', 'integer', 'min:50', 'max:100'],
        ];
    }

    /** @return array{trec_provider_number: string|null, contact_name: string|null, contact_email: string|null, contact_phone: string|null, ce_authority: bool, instructor_share: int} */
    public function values(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->toString() : null;

        return [
            'trec_provider_number' => $text('trec_provider_number'), 'contact_name' => $text('contact_name'), 'contact_email' => $text('contact_email'), 'contact_phone' => $text('contact_phone'),
            'ce_authority' => $this->boolean('ce_authority'), 'instructor_share' => $this->integer('instructor_share'),
        ];
    }
}
