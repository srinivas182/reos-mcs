<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SitePage;
use App\Models\SitePost;
use App\Site\DefaultSite;
use Illuminate\Http\Response;

/**
 * /llms.txt (S22, A22.6): a short, plain guide to realpod.app for AI
 * assistants and answer engines: what RealPod is, its pages with one line
 * each, and the published guides. Follows the llms.txt proposal's format.
 */
final class LlmsTxtController extends Controller
{
    public function __invoke(): Response
    {
        $line = static fn (array $words): string => is_string($words['en'] ?? null) ? $words['en'] : '';
        $lines = ['# '.config()->string('app.name'), '', '> '.(string) __('siteDefaults.home.meta.description', [], 'en'), '', '## Pages', ''];

        foreach (DefaultSite::slugs() as $slug) {
            $page = SitePage::query()->where('slug', $slug)->whereNotNull('published_at')->first();
            $default = $page === null ? DefaultSite::page($slug) : null;
            $title = $page !== null ? $line($page->title) : $line($default['title'] ?? []);
            $description = $page !== null ? $line($page->description) : $line($default['description'] ?? []);
            $lines[] = '- ['.$title.']('.url($slug === 'home' ? '/' : $slug).'): '.$description;
        }

        $posts = SitePost::query()->where('status', 'published')->where('published_at', '<=', now())->orderByDesc('published_at')->limit(100)->get();
        if ($posts->isNotEmpty()) {
            $lines = [...$lines, '', '## Guides', ''];
            foreach ($posts as $post) {
                $lines[] = '- ['.$line($post->title).']('.route('site.post', $post->slug).'): '.$line($post->summary);
            }
        }

        $lines = [...$lines, '', '## Optional', '', '- [Sitemap]('.url('/sitemap.xml').')', ''];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
