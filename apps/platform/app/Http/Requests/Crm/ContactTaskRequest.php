<?php

declare(strict_types=1);

namespace App\Http\Requests\Crm;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** A task about a contact (B8.3): what, and on which day. */
final class ContactTaskRequest extends FormRequest
{
    /** @return array<string, array<int, ValidationRule|string>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:1', 'max:200'],
            /** The day it's due, `YYYY-MM-DD`. */
            // Not in the past: a new task can't already be late (S23.8, B184). A day of slack for time zones.
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.CarbonImmutable::now()->subDay()->toDateString()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['due_date.after_or_equal' => (string) __('crm.hub.duePast')];
    }

    public function title(): string
    {
        return trim($this->string('title')->toString());
    }

    public function due(): ?CarbonImmutable
    {
        return $this->filled('due_date') ? CarbonImmutable::createFromFormat('Y-m-d', $this->string('due_date')->toString())?->startOfDay() : null;
    }
}
