<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\SitePost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A blog post (S22, A22.3): its web address, words in English (required)
 * and Spanish, cover image, and whether it is published and from when.
 */
final class SitePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $post = $this->route('post');

        return [
            'slug' => ['required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'min:3', 'max:80', Rule::unique('site_posts', 'slug')->ignore($post instanceof SitePost ? $post->id : null)],
            'title.en' => ['required', 'string', 'max:140'],
            'title.es' => ['nullable', 'string', 'max:140'],
            'summary.en' => ['nullable', 'string', 'max:300'],
            'summary.es' => ['nullable', 'string', 'max:300'],
            'body.en' => ['required', 'string', 'max:20000'],
            'body.es' => ['nullable', 'string', 'max:20000'],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('site_media', 'id')->whereNull('deleted_at')],
            'status' => ['required', 'string', Rule::in(SitePost::STATUSES)],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /** @return array{slug: string, title: array{en: string, es: string}, summary: array{en: string, es: string}, body: array{en: string, es: string}, cover_media_id: int|null, status: string, published_at: string|null} */
    public function postData(): array
    {
        $words = function (string $key): array {
            $en = $this->input("{$key}.en");
            $es = $this->input("{$key}.es");
            $clean = static fn (mixed $v): string => is_string($v) ? trim(strip_tags(str_replace("\r\n", "\n", $v))) : '';

            return ['en' => $clean($en), 'es' => $clean($es)];
        };
        $cover = $this->input('cover_media_id');
        $at = $this->input('published_at');

        return [
            'slug' => (string) $this->string('slug'),
            'title' => $words('title'),
            'summary' => $words('summary'),
            'body' => $words('body'),
            'cover_media_id' => is_numeric($cover) ? (int) $cover : null,
            'status' => (string) $this->string('status'),
            'published_at' => is_string($at) && $at !== '' ? $at : null,
        ];
    }
}
