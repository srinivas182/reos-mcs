<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Illuminate\Foundation\Http\FormRequest;

/** A member action with nothing to choose (A18.1a); the request exists for the route's contract. */
final class MembersActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }
}
