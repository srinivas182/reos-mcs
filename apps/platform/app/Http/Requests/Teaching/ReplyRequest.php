<?php

declare(strict_types=1);

namespace App\Http\Requests\Teaching;

use Illuminate\Foundation\Http\FormRequest;

/** A reply to a session review (A18.3). */
final class ReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->can('learning.teach') || $user->can('mentees.support'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reply' => ['required', 'string', 'max:1000'],
        ];
    }
}
