<?php

declare(strict_types=1);

namespace App\Http\Requests\Brokerage;

use App\Brokerage\WorkingHours;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** How many working hours an item may wait before the office admins are told (A15.3), and whether coordinator shares need approval (A21.1). Send either or both. */
final class ApprovalSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'fallback_hours' => ['required_without_all:coordinator_approval,timezone', 'integer', 'min:1', 'max:40'],
            /** Ask the broker before an agent shares a deal with a transaction coordinator. */
            'coordinator_approval' => ['required_without_all:fallback_hours,timezone', 'boolean'],
            /** The brokerage's time zone: working hours, lead routing and the morning brief (A21.3). */
            'timezone' => ['required_without_all:fallback_hours,coordinator_approval', 'string', Rule::in(array_keys(WorkingHours::ZONES))],
        ];
    }
}
