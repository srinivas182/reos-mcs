<?php

declare(strict_types=1);

namespace App\Http\Requests\Crm;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/** A contact the agent adds in REOS (B8.3b): a name, an email or a phone at least. */
final class AddContactRequest extends FormRequest
{
    /** @return array<string, array<int, ValidationRule|Closure|string>> */
    public function rules(): array
    {
        return [
            'first_name' => ['nullable', 'string', 'max:100', 'required_without_all:last_name,email,phone'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email:rfc,filter', 'max:191'],
            // Kept only if it's a number the contact can keep (S23.13).
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-.\s]{7,40}$/', static function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && PhoneNumber::normalise($value) === null) {
                    $fail(__('leads.errors.phone'));
                }
            }],
            'stage' => ['nullable', 'string', 'max:60'],
            // Comma-separated tags (S23.4, B027).
            'tags' => ['nullable', 'string', 'max:300'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        // Plain words (S23.8, B186).
        return ['first_name.required_without_all' => (string) __('crm.add.needSomething')];
    }

    /** @return array{first_name: string|null, last_name: string|null, emails: list<string>, phones: list<string>, stage: string|null, tags: list<string>} */
    public function person(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? trim($this->string($key)->toString()) : null;
        $email = $text('email');
        $phone = $text('phone');

        return ['first_name' => $text('first_name'), 'last_name' => $text('last_name'), 'emails' => $email === null ? [] : [$email], 'phones' => $phone === null ? [] : [$phone], 'stage' => $text('stage'),
            'tags' => array_values(array_unique(array_filter(array_map(static fn (string $t): string => mb_substr(ltrim(trim($t), '#'), 0, 40), explode(',', (string) $text('tags'))), static fn (string $t): bool => $t !== ''))),
        ];
    }
}
