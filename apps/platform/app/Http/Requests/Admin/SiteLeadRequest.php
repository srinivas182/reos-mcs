<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\SiteLead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Working a website request (S22, A22.3): its status and a note for the team. */
final class SiteLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(SiteLead::STATUSES)],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
