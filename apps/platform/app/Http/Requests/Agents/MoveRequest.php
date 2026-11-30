<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An invite code to join another brokerage or team (A14.3), or the token from
 * an invite link the app opened (C21.6), and the agent's confirmation.
 */
final class MoveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'code' => ['required_without:token', 'nullable', 'string', 'max:20'],
            'token' => ['required_without:code', 'nullable', 'string', 'regex:/^[A-Za-z0-9]{48}$/'],
            'confirm' => ['sometimes', 'boolean'],
        ];
    }
}
