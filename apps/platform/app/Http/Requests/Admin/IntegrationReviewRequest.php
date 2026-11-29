<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\IntegrationReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A partner review's status (B18.3). */
final class IntegrationReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(IntegrationReview::STATUSES)],
            'reference' => ['nullable', 'string', 'max:120'],
            'submitted_on' => ['nullable', 'date'],
            'decided_on' => ['nullable', 'date', 'after_or_equal:submitted_on'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array{status: string, reference: string|null, submitted_on: string|null, decided_on: string|null, notes: string|null} */
    public function values(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->toString() : null;

        return ['status' => $this->string('status')->toString(), 'reference' => $text('reference'), 'submitted_on' => $text('submitted_on'), 'decided_on' => $text('decided_on'), 'notes' => $text('notes')];
    }
}
