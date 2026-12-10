<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Site\SiteBlocks;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A page saved in the website builder (S22, A22.2): its browser title and
 * search description in English and Spanish, and its sections, which
 * SiteBlocks checks field by field.
 */
final class SitePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'array'],
            'title.en' => ['required', 'string', 'max:120'],
            'title.es' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'array'],
            'description.en' => ['nullable', 'string', 'max:300'],
            'description.es' => ['nullable', 'string', 'max:300'],
            'blocks' => ['present', 'array', 'max:'.SiteBlocks::MAX_BLOCKS],
        ];
    }

    /** @return array{en: string, es: string} */
    public function words(string $key): array
    {
        $out = [];
        foreach (SiteBlocks::LANGUAGES as $language) {
            $value = $this->input("{$key}.{$language}");
            $out[$language] = is_string($value) ? trim(strip_tags($value)) : '';
        }

        return ['en' => $out['en'], 'es' => $out['es']];
    }
}
