<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\SitePage;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * The website builder's changes to a page (S22, A22.2). Edits go to the
 * page's draft; visitors keep seeing the published sections until the
 * super admin publishes. Every change is audited.
 */
final readonly class SiteEditor
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Saves the draft: the page's title and description (live at once, they
     * are search details) and its sections (kept as a draft).
     *
     * @param  array{en: string, es: string}  $title
     * @param  array{en: string, es: string}  $description
     */
    public function saveDraft(SitePage $page, array $title, array $description, mixed $blocks, User $actor): SitePage
    {
        $clean = SiteBlocks::clean($blocks);

        $page->update([
            'title' => $title,
            'description' => $description,
            'draft_blocks' => $clean === $page->blocks ? null : $clean,
            'updated_by' => $actor->id,
        ]);
        $this->audit->record('site.draft_saved', 'site_page', $page->slug, ['sections' => count($clean)], $actor);

        return $page;
    }

    /** Puts the draft live. With no draft, nothing changes. */
    public function publish(SitePage $page, User $actor): SitePage
    {
        if ($page->draft_blocks === null) {
            return $page;
        }

        DB::transaction(function () use ($page, $actor): void {
            $before = count($page->blocks);
            $page->update(['blocks' => SiteBlocks::clean($page->draft_blocks), 'draft_blocks' => null, 'published_at' => now(), 'updated_by' => $actor->id]);
            $this->audit->record('site.page_published', 'site_page', $page->slug, ['before' => $before, 'after' => count($page->blocks)], $actor);
        });

        return $page;
    }

    /** Throws the draft away; the published page stays as it is. */
    public function discard(SitePage $page, User $actor): SitePage
    {
        $page->update(['draft_blocks' => null, 'updated_by' => $actor->id]);
        $this->audit->record('site.draft_discarded', 'site_page', $page->slug, [], $actor);

        return $page;
    }

    /**
     * Makes RealPod's default version of the page the draft, to review and
     * publish. Pages that have no default (none yet) are left alone.
     */
    public function reset(SitePage $page, User $actor): SitePage
    {
        $default = DefaultSite::page($page->slug);
        if ($default === null) {
            return $page;
        }

        $page->update(['draft_blocks' => $default['blocks'], 'title' => $default['title'], 'description' => $default['description'], 'updated_by' => $actor->id]);
        $this->audit->record('site.page_reset', 'site_page', $page->slug, [], $actor);

        return $page;
    }
}
