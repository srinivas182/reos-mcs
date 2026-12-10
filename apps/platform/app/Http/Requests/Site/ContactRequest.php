<?php

declare(strict_types=1);

namespace App\Http\Requests\Site;

use App\Http\Controllers\Onboarding\PublicSiteController;
use App\Models\SiteLead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A message from realpod.app/contact (S22): what it's about, who is asking
 * and how to reply. `website` is a hidden field people never fill in.
 */
final class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'topic' => ['required', 'string', Rule::in(SiteLead::TOPICS)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ().-]{7,30}$/'],
            'organisation' => ['nullable', 'string', 'max:160'],
            'audience' => ['nullable', 'string', Rule::in(PublicSiteController::AUDIENCES)],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'website' => ['prohibited'],
        ];
    }

    /** @return array{topic: string, name: string, email: string, phone: string|null, organisation: string|null, audience: string|null, message: string} */
    public function lead(): array
    {
        $text = fn (string $key): ?string => is_string($this->input($key)) && trim($this->input($key)) !== '' ? trim(strip_tags($this->input($key))) : null;

        return [
            'topic' => (string) $text('topic'),
            'name' => (string) $text('name'),
            'email' => mb_strtolower((string) $text('email')),
            'phone' => $text('phone'),
            'organisation' => $text('organisation'),
            'audience' => $text('audience'),
            'message' => (string) $text('message'),
        ];
    }
}
