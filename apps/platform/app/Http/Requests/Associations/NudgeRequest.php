<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** Nudge members about CE (A18.1a): the ones listed, or everyone behind or overdue. */
final class NudgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['member_ids' => ['nullable', 'array', 'max:500'], 'member_ids.*' => ['integer']];
    }

    /** @return list<int>|null */
    public function ids(): ?array
    {
        if (! $this->filled('member_ids')) {
            return null;
        }

        $out = [];

        foreach ((array) $this->input('member_ids') as $id) {
            if (is_numeric($id)) {
                $out[] = (int) $id;
            }
        }

        return $out;
    }
}
