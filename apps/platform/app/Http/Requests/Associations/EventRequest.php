<?php

declare(strict_types=1);

namespace App\Http\Requests\Associations;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** An association event (A18.1b): for CE only with an approved course number and its hours. */
final class EventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:160'],
            'about' => ['nullable', 'string', 'max:2000'],
            'format' => ['required', 'string', 'in:online,in_person'],
            'starts_at' => ['required', 'date', 'after:now'],
            'minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'place' => ['nullable', 'required_if:format,in_person', 'string', 'max:200'],
            'join_url' => ['nullable', 'required_if:format,online', 'url:https', 'max:500'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:20000'],
            'ce_course_number' => ['nullable', 'string', 'max:40'],
            'ce_hours' => ['nullable', 'numeric', 'min:0.5', 'max:30'],
            'ce_course_code' => ['nullable', 'string', 'max:40'],
            // Paid events (C21.7), in cents: empty member price is free for members; empty public price is members only.
            'member_price_cents' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'public_price_cents' => ['nullable', 'integer', 'min:0', 'max:500000'],
        ];
    }

    /** @return array{title: string, about: string|null, format: string, starts_at: CarbonImmutable, minutes: int, place: string|null, join_url: string|null, capacity: int|null, ce_course_number: string|null, ce_hours: float|null, ce_course_code: string|null, member_price_cents: int|null, public_price_cents: int|null} */
    public function values(): array
    {
        $text = fn (string $key): ?string => $this->filled($key) ? $this->string($key)->trim()->toString() : null;

        return [
            'title' => $this->string('title')->trim()->toString(), 'about' => $text('about'), 'format' => $this->string('format')->toString(),
            'starts_at' => CarbonImmutable::parse($this->string('starts_at')->toString()), 'minutes' => $this->integer('minutes'),
            'place' => $this->input('format') === 'in_person' ? $text('place') : null, 'join_url' => $this->input('format') === 'online' ? $text('join_url') : null,
            'capacity' => $this->filled('capacity') ? $this->integer('capacity') : null,
            'ce_course_number' => $text('ce_course_number'), 'ce_hours' => $this->filled('ce_hours') ? round($this->float('ce_hours'), 1) : null, 'ce_course_code' => $text('ce_course_code'),
            'member_price_cents' => $this->filled('member_price_cents') && $this->integer('member_price_cents') > 0 ? $this->integer('member_price_cents') : null,
            'public_price_cents' => $this->filled('public_price_cents') ? $this->integer('public_price_cents') : null,
        ];
    }
}
