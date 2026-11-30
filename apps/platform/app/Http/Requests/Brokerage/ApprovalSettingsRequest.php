<?php

declare(strict_types=1);

namespace App\Http\Requests\Brokerage;

use Illuminate\Foundation\Http\FormRequest;

/** How many working hours an item may wait before the office admins are told (A15.3), and whether coordinator shares need approval (A21.1). Send either or both. */
final class ApprovalSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'fallback_hours' => ['required_without:coordinator_approval', 'integer', 'min:1', 'max:40'],
            /** Ask the broker before an agent shares a deal with a transaction coordinator. */
            'coordinator_approval' => ['required_without:fallback_hours', 'boolean'],
        ];
    }
}
