<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An image for the website (S22, A22.3): a JPEG, PNG or WebP up to 8 MB on
 * upload, and what it shows in English (required) and Spanish.
 */
final class SiteMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'image' => [$this->isMethod('post') ? 'required' : 'prohibited', 'file', 'mimes:jpeg,png,webp', 'max:8192'],
            'alt' => ['required', 'array'],
            'alt.en' => ['required', 'string', 'max:200'],
            'alt.es' => ['nullable', 'string', 'max:200'],
        ];
    }

    /** @return array{en: string, es: string} */
    public function alt(): array
    {
        $en = $this->input('alt.en');
        $es = $this->input('alt.es');

        return ['en' => is_string($en) ? trim(strip_tags($en)) : '', 'es' => is_string($es) ? trim(strip_tags($es)) : ''];
    }
}
