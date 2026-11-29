<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use App\Models\AssociationProgram;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** An association program (A18.1b). */
final class ProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'about' => ['nullable', 'string', 'max:2000'],
            'audience' => ['required', Rule::in(AssociationProgram::AUDIENCES)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:20000'],
        ];
    }

    /** @return array{title: string, about: string|null, audience: string, starts_on: string|null, ends_on: string|null, capacity: int|null} */
    public function values(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->toString() : null;

        return [
            'title' => $this->string('title')->trim()->toString(), 'about' => $text('about'), 'audience' => $this->string('audience')->toString(),
            'starts_on' => $text('starts_on'), 'ends_on' => $text('ends_on'), 'capacity' => $this->filled('capacity') ? $this->integer('capacity') : null,
        ];
    }
}
