<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Website;

use App\Billing\Buyer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SitePageRequest;
use App\Models\SiteLead;
use App\Models\SiteMedia;
use App\Models\SitePage;
use App\Models\User;
use App\Site\BlockType;
use App\Site\DefaultSite;
use App\Site\SiteBlocks;
use App\Site\SiteEditor;
use App\Site\SitePages;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The website builder (S22, A22.2; super admin back office): the pages of
 * realpod.app, each edited as a draft, previewed, then published.
 */
final class WebsiteController extends Controller
{
    public function index(SitePages $pages, #[CurrentUser] User $actor): Response
    {
        // Pages new in this release appear here ready to edit.
        $pages->installDefaults($actor);
        $order = array_flip(DefaultSite::slugs());

        return Inertia::render('admin/website/index', [
            'pages' => SitePage::query()->with('editor:id,name')->get()
                ->sortBy(static fn (SitePage $p): int => $order[$p->slug] ?? PHP_INT_MAX)
                ->map(static fn (SitePage $p): array => [
                    'id' => $p->id,
                    'slug' => $p->slug,
                    'path' => $p->slug === 'home' ? '/' : '/'.$p->slug,
                    'kind' => $p->kind,
                    'title' => $p->title,
                    'draft' => $p->draft_blocks !== null,
                    'sections' => count($p->blocks),
                    'published_at' => $p->published_at?->toIso8601String(),
                    'updated_at' => $p->updated_at?->toIso8601String(),
                    'editor' => $p->editor?->name,
                ])->values()->all(),
            'newRequests' => SiteLead::query()->where('status', 'new')->count(),
        ]);
    }

    public function edit(SitePage $page): Response
    {
        return Inertia::render('admin/website/edit', [
            'page' => [
                'id' => $page->id,
                'slug' => $page->slug,
                'path' => $page->slug === 'home' ? '/' : '/'.$page->slug,
                'title' => ['en' => $page->title['en'] ?? '', 'es' => $page->title['es'] ?? ''],
                'description' => ['en' => $page->description['en'] ?? '', 'es' => $page->description['es'] ?? ''],
                'blocks' => $page->draft_blocks ?? $page->blocks,
                'draft' => $page->draft_blocks !== null,
                'hasDefault' => DefaultSite::has($page->slug),
                'published_at' => $page->published_at?->toIso8601String(),
            ],
            'schema' => array_map(static fn (BlockType $type): array => [
                'type' => $type->value,
                'words' => $type->words(),
                'settings' => $type->settings(),
                'itemWords' => $type->itemWords(),
                'itemSettings' => $type->itemSettings(),
                'maxItems' => $type->maxItems(),
            ], BlockType::cases()),
            'options' => [
                'icon' => SiteBlocks::ICONS,
                'visual' => SiteBlocks::VISUALS,
                'tone' => SiteBlocks::TONES,
                'side' => SiteBlocks::SIDES,
                'buyer' => Buyer::values(),
            ],
            'maxBlocks' => SiteBlocks::MAX_BLOCKS,
            // Photos from the media library (A22.3) for Opening and Showcase sections.
            'media' => SiteMedia::query()->latest()->limit(300)->get()->map(static fn (SiteMedia $m): array => $m->forPage())->values()->all(),
        ]);
    }

    public function update(SitePageRequest $request, SitePage $page, SiteEditor $editor, #[CurrentUser] User $actor): RedirectResponse
    {
        $editor->saveDraft($page, $request->words('title'), $request->words('description'), $request->input('blocks'), $actor);

        return back();
    }

    public function publish(SitePage $page, SiteEditor $editor, #[CurrentUser] User $actor): RedirectResponse
    {
        $editor->publish($page, $actor);

        return back();
    }

    public function discard(SitePage $page, SiteEditor $editor, #[CurrentUser] User $actor): RedirectResponse
    {
        $editor->discard($page, $actor);

        return back();
    }

    public function reset(SitePage $page, SiteEditor $editor, #[CurrentUser] User $actor): RedirectResponse
    {
        $editor->reset($page, $actor);

        return back();
    }

    /** The draft as visitors would see it, in the website's own layout. */
    public function preview(SitePage $page, SitePages $pages, #[CurrentUser] User $actor): Response
    {
        $shown = $pages->shown([
            'slug' => $page->slug, 'kind' => $page->kind, 'title' => $page->title, 'description' => $page->description,
            'blocks' => $page->draft_blocks ?? $page->blocks,
        ], $actor);

        return Inertia::render('site/page', [...$shown, 'draftPreview' => ['back' => route('website.edit', $page)]]);
    }
}
