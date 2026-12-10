<?php

declare(strict_types=1);

namespace App\Http\Controllers\Listings;

use App\Http\Controllers\Controller;
use App\Models\AgentPage;
use App\Models\SitePost;
use App\Site\DefaultSite;
use App\Support\SearchIndexing;
use Illuminate\Http\Response;

/** The sitemap and robots.txt (B14.1): the website's pages (S22) and published agent pages, for search engines. */
final class SitemapController extends Controller
{
    /** Search engines read at most this many; enough for every Texas agent on REOS for years. */
    private const LIMIT = 45000;

    public function sitemap(): Response
    {
        $pages = AgentPage::query()->where('published', true)->orderBy('id')->limit(self::LIMIT)->get(['handle', 'updated_at']);

        $site = array_map(static fn (string $slug): string => url($slug === 'home' ? '/' : $slug), DefaultSite::slugs());
        // The blog and its published posts (A22.3).
        $site[] = route('site.blog');
        foreach (SitePost::query()->where('status', 'published')->where('published_at', '<=', now())->orderByDesc('published_at')->limit(5000)->pluck('slug') as $slug) {
            $site[] = route('site.post', $slug);
        }

        return response()->view('public.sitemap', ['site' => $site, 'pages' => $pages], 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    public function robots(): Response
    {
        // Only the live site is open to search engines (ADR 0113): a preview or staging copy says Disallow: /.
        $rule = SearchIndexing::allowed() ? 'Disallow:' : 'Disallow: /';

        return response("User-agent: *\n{$rule}\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
