<?php

declare(strict_types=1);

namespace App\Site;

use App\Billing\Buyer;
use App\Models\SiteMedia;
use App\Models\SitePage;
use App\Models\User;
use App\Services\Audit\AuditLogger;

/**
 * The website's pages (S22, ADR 0114): what a visitor sees on a path, and
 * putting the default pages in place. A page that was never saved is shown
 * from the defaults, so the site works before anyone opens the builder and
 * nothing is written while a visitor reads.
 *
 * @phpstan-import-type Block from SiteBlocks
 * @phpstan-import-type Plan from SitePlans
 *
 * @phpstan-type Media array{id: int, url: string, alt: array{en: string, es: string}, width: int, height: int}
 * @phpstan-type Shown array{page: array{slug: string, kind: string, title: array<string, string>, description: array<string, string>}, blocks: list<Block>, plans: array<string, list<Plan>>, media: array<int, Media>}
 */
final readonly class SitePages
{
    public function __construct(private SitePlans $plans, private AuditLogger $audit) {}

    /**
     * The published page on a path, or its default; null when neither exists.
     *
     * @return Shown|null
     */
    public function show(string $slug, ?User $viewer): ?array
    {
        $saved = SitePage::query()->where('slug', $slug)->whereNotNull('published_at')->first();
        $page = $saved === null ? DefaultSite::page($slug) : [
            'slug' => $saved->slug, 'kind' => $saved->kind, 'title' => $saved->title, 'description' => $saved->description, 'blocks' => $saved->blocks,
        ];
        if ($page === null) {
            return null;
        }

        return $this->shown($page, $viewer);
    }

    /**
     * A page as visitors would see it: hidden sections left out and live prices
     * added for each Packages section (keyed by the section's id).
     *
     * @param  array{slug: string, kind: string, title: array<string, string>, description: array<string, string>, blocks: list<array<string, mixed>>}  $page
     * @return Shown
     */
    public function shown(array $page, ?User $viewer): array
    {
        $blocks = array_values(array_filter(
            SiteBlocks::clean($page['blocks']),
            static fn (array $block): bool => ! $block['hidden'],
        ));
        $plans = [];
        $images = [];

        foreach ($blocks as $block) {
            $image = $block['settings']['image'] ?? null;
            if (is_string($image)) {
                $images[] = (int) $image;
            }
            if ($block['type'] === BlockType::Packages->value) {
                $buyer = Buyer::tryFrom(is_string($block['settings']['buyer'] ?? null) ? $block['settings']['buyer'] : '') ?? Buyer::Candidate;
                $plans[$block['id']] = $this->plans->forBuyer($buyer, $viewer);
            }
        }

        return [
            'page' => ['slug' => $page['slug'], 'kind' => $page['kind'], 'title' => $page['title'], 'description' => $page['description']],
            'blocks' => $blocks,
            'plans' => $plans,
            // Uploaded photos the sections show (A22.3), by id.
            'media' => SiteMedia::query()->whereKey($images)->get()
                ->mapWithKeys(static fn (SiteMedia $m): array => [$m->id => $m->forPage()])->all(),
        ];
    }

    /**
     * Saves every default page that isn't in the database yet, published.
     * Pages already there are left alone, so edits survive every deploy.
     *
     * @return list<string> The slugs added.
     */
    public function installDefaults(?User $actor = null): array
    {
        $added = [];

        foreach (DefaultSite::slugs() as $slug) {
            if (SitePage::query()->where('slug', $slug)->exists()) {
                continue;
            }
            $page = DefaultSite::page($slug);
            if ($page === null) {
                continue;
            }
            SitePage::query()->create([...$page, 'published_at' => now(), 'updated_by' => $actor?->id]);
            $added[] = $slug;
        }

        $posts = app(SitePosts::class)->installStarters();

        if ($added !== [] || $posts !== []) {
            $this->audit->record('site.defaults_installed', 'site_page', 'website', ['pages' => $added, 'posts' => $posts], $actor);
        }

        return $added;
    }
}
