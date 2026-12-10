<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\SitePost;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Carbon;

/**
 * The website's blog (S22, A22.3): posts in English and Spanish, kept as
 * drafts until published, and the starter guides RealPod ships as drafts
 * for the team to review.
 */
final readonly class SitePosts
{
    /** Starter guides (words in `siteDefaults.posts.*`). */
    public const STARTERS = ['texas-license-steps', 'texas-ce-what-to-track', 'fair-housing-ad-checklist'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{slug: string, title: array{en: string, es: string}, summary: array{en: string, es: string}, body: array{en: string, es: string}, cover_media_id: int|null, status: string, published_at: string|null}  $data
     */
    public function save(?SitePost $post, array $data, User $actor): SitePost
    {
        // A chosen date wins; publishing without one keeps the first publish date, or uses now.
        $publishedAt = match (true) {
            $data['published_at'] !== null => Carbon::parse($data['published_at']),
            $data['status'] === 'published' => $post !== null && $post->published_at !== null ? $post->published_at : now(),
            default => null,
        };

        $attributes = [...$data, 'published_at' => $publishedAt, 'updated_by' => $actor->id];
        $wasLive = $post?->status === 'published';

        if ($post === null) {
            $post = SitePost::query()->create($attributes);
            $this->audit->record('site.post_created', 'site_post', $post->slug, ['status' => $post->status], $actor);
        } else {
            $post->update($attributes);
            $this->audit->record('site.post_updated', 'site_post', $post->slug, ['status' => $post->status], $actor);
        }

        if (! $wasLive && $post->status === 'published') {
            $this->audit->record('site.post_published', 'site_post', $post->slug, [], $actor);
        }

        return $post;
    }

    public function remove(SitePost $post, User $actor): void
    {
        $post->delete();
        $this->audit->record('site.post_removed', 'site_post', $post->slug, [], $actor);
    }

    public function restore(SitePost $post, User $actor): void
    {
        $post->restore();
        $this->audit->record('site.post_restored', 'site_post', $post->slug, [], $actor);
    }

    /**
     * Adds the starter guides as drafts, once: a guide that was ever saved
     * (even removed since) is not added again.
     *
     * @return list<string>
     */
    public function installStarters(): array
    {
        $added = [];
        foreach (self::STARTERS as $slug) {
            if (SitePost::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }
            $words = static function (string $field) use ($slug): array {
                $out = [];
                foreach (SiteBlocks::LANGUAGES as $language) {
                    $key = "siteDefaults.posts.{$slug}.{$field}";
                    $value = __($key, [], $language);
                    $out[$language] = is_string($value) && $value !== $key ? $value : '';
                }

                return ['en' => $out['en'], 'es' => $out['es']];
            };
            SitePost::query()->create([
                'slug' => $slug, 'title' => $words('title'), 'summary' => $words('summary'), 'body' => $words('body'), 'status' => 'draft',
            ]);
            $added[] = $slug;
        }

        return $added;
    }
}
