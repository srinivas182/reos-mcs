<?php

declare(strict_types=1);

namespace App\Http\Requests\Coordinators;

use Illuminate\Foundation\Http\FormRequest;

/** Sharing a deal with a coordinator who isn't on REOS, by email (A21.2). */
final class ShareByEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            /** The coordinator's name, as the email greets them. */
            'name' => ['required', 'string', 'max:120'],
            /** Where the link goes. Only this address can ask for a new one. */
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            /** The language of their email and page. */
            'locale' => ['sometimes', 'string', 'in:en,es'],
            'switches' => ['present', 'array'],
            'switches.dates' => ['sometimes', 'boolean'],
            'switches.documents' => ['sometimes', 'boolean'],
            'switches.parties' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, bool> */
    public function switches(): array
    {
        $out = [];

        foreach (['dates', 'documents', 'parties'] as $key) {
            if ($this->has('switches.'.$key)) {
                $out[$key] = $this->boolean('switches.'.$key);
            }
        }

        return $out;
    }
}
