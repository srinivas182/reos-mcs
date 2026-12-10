<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\SitePost;
use App\Support\SearchIndexing;

/**
 * What the server writes into a public page's <head> and <noscript> (S22,
 * A22.6), so link previews (WhatsApp, LinkedIn, Slack), search engines and
 * AI answer engines see the page without running JavaScript:
 *
 *  - the title, description, canonical address and robots rule;
 *  - Open Graph and Twitter card tags with a 1200×630 share image;
 *  - JSON-LD: the organization, the website, the page, its breadcrumbs,
 *    its questions and answers (FAQPage) and, for a post, the article;
 *  - the page's words as plain HTML for crawlers that don't run scripts.
 *
 * @phpstan-import-type Block from SiteBlocks
 * @phpstan-import-type Plan from SitePlans
 *
 * @phpstan-type Section array{heading: string, lines: list<string>, links: list<array{href: string, text: string}>}
 * @phpstan-type Meta array{title: string, description: string, canonical: string, image: string, imageAlt: string, type: string, locale: string, robots: string, jsonLd: list<array<string, mixed>>, sections: list<Section>}
 */
final class SiteMeta
{
    /** Share images drawn for each page (public/og/{name}.png, 1200×630). */
    private const IMAGES = ['home', 'candidates', 'agents', 'brokerages', 'schools', 'associations', 'service-providers', 'about', 'pricing', 'contact', 'blog'];

    /**
     * @param  array{page: array{slug: string, kind: string, title: array<string, string>, description: array<string, string>}, blocks: list<Block>, plans: array<string, list<Plan>>}  $shown
     * @return Meta
     */
    public static function forPage(array $shown, string $path): array
    {
        $language = self::language();
        $state = app(SitePlans::class)->stateName();
        $words = static fn (array $text): array => self::words($text, $language, $state);
        $page = $shown['page'];
        $title = self::pick($page['title'], $language);
        $description = self::pick($page['description'], $language);
        $slug = $page['slug'];
        $image = str_starts_with($slug, 'for/') ? substr($slug, 4) : $slug;

        $sections = [];
        $faq = [];
        foreach ($shown['blocks'] as $block) {
            $w = $words($block['text']);
            $lines = array_values(array_filter([$w['badge'] ?? '', $w['intro'] ?? '', ...preg_split('/\n{2,}/', $w['body'] ?? '') ?: []]));
            $links = [];

            foreach ($block['items'] as $item) {
                $iw = $words($item['text']);
                if (isset($iw['question'])) {
                    $faq[] = ['q' => $iw['question'], 'a' => $iw['answer'] ?? ''];
                    $lines[] = trim($iw['question'].' '.($iw['answer'] ?? ''));
                } elseif (isset($iw['value'])) {
                    $lines[] = trim($iw['value'].' '.($iw['label'] ?? ''));
                } else {
                    $lines[] = trim(($iw['title'] ?? '').(isset($iw['title'], $iw['text']) ? ': ' : '').($iw['text'] ?? ''));
                }
                $href = $item['settings']['href'] ?? null;
                if (is_string($href) && $href !== '' && ($iw['title'] ?? '') !== '') {
                    $links[] = ['href' => self::absolute($href), 'text' => $iw['title']];
                }
            }

            foreach ($shown['plans'][$block['id']] ?? [] as $plan) {
                $lines[] = $plan['product'].': $'.number_format($plan['amount'] / 100, 2).($plan['interval'] === 'once' ? '' : ' / '.$plan['interval']);
            }

            foreach (['primary_href' => 'primary', 'secondary_href' => 'secondary', 'button_href' => 'button'] as $setting => $label) {
                $href = $block['settings'][$setting] ?? null;
                if (is_string($href) && ($w[$label] ?? '') !== '') {
                    $links[] = ['href' => self::absolute($href), 'text' => $w[$label]];
                }
            }

            $sections[] = ['heading' => $w['title'] ?? '', 'lines' => array_values(array_filter($lines, static fn (string $l): bool => $l !== '')), 'links' => $links];
        }

        $canonical = self::absolute($path);
        $graph = [...self::site($language), self::webPage($canonical, $title, $description, $language)];
        if ($slug !== 'home') {
            $graph[] = self::breadcrumbs([[url('/'), 'RealPod'], [$canonical, $title]]);
        }
        if ($faq !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $canonical.'#faq',
                'mainEntity' => array_map(static fn (array $f): array => [
                    '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
                ], $faq),
            ];
        }

        return self::meta($title, $description, $canonical, in_array($image, self::IMAGES, true) ? $image : 'home', 'website', $language, $graph, $sections);
    }

    /**
     * @param  array<int, array{slug: string, title: array{en?: string, es?: string}, summary: array{en?: string, es?: string}}>  $posts
     * @return Meta
     */
    public static function forBlog(array $posts): array
    {
        $language = self::language();
        $title = (string) __('site.blog.title', [], $language);
        $description = (string) __('site.blog.intro', [], $language);
        $canonical = route('site.blog');
        $posts = array_values($posts);
        $lines = array_map(static fn (array $p): string => self::pick($p['title'], $language).': '.self::pick($p['summary'], $language), $posts);
        $links = array_map(static fn (array $p): array => ['href' => route('site.post', $p['slug']), 'text' => self::pick($p['title'], $language)], $posts);
        $graph = [
            ...self::site($language),
            ['@type' => 'Blog', '@id' => $canonical, 'url' => $canonical, 'name' => $title, 'description' => $description, 'inLanguage' => $language, 'publisher' => ['@id' => url('/').'#organization']],
            self::breadcrumbs([[url('/'), 'RealPod'], [$canonical, $title]]),
        ];

        return self::meta($title, $description, $canonical, 'blog', 'website', $language, $graph, [['heading' => $title, 'lines' => [$description, ...$lines], 'links' => $links]]);
    }

    /** @return Meta */
    public static function forPost(SitePost $post): array
    {
        $language = self::language();
        $title = self::pick($post->title, $language);
        $description = self::pick($post->summary, $language);
        $canonical = route('site.post', $post->slug);
        $image = $post->cover?->forPage()['url'];
        $body = self::pick($post->body, $language);
        $lines = array_values(array_filter(array_map(static fn (string $l): string => trim(preg_replace('/^(## |- )/', '', $l) ?? ''), preg_split('/\n+/', $body) ?: [])));

        $graph = [
            ...self::site($language),
            [
                '@type' => 'BlogPosting',
                '@id' => $canonical.'#article',
                'mainEntityOfPage' => $canonical,
                'headline' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => ($post->updated_at ?? $post->published_at)?->toIso8601String(),
                'image' => $image ?? url('/og/blog.png'),
                'author' => ['@id' => url('/').'#organization'],
                'publisher' => ['@id' => url('/').'#organization'],
            ],
            self::breadcrumbs([[url('/'), 'RealPod'], [route('site.blog'), (string) __('site.blog.title', [], $language)], [$canonical, $title]]),
        ];

        $meta = self::meta($title, $description, $canonical, 'blog', 'article', $language, $graph, [['heading' => $title, 'lines' => [$description, ...$lines], 'links' => []]]);
        if ($image !== null) {
            $meta['image'] = $image;
            $meta['imageAlt'] = self::pick($post->cover->alt ?? [], $language);
        }

        return $meta;
    }

    /**
     * @param  list<array<string, mixed>>  $graph
     * @param  list<Section>  $sections
     * @return Meta
     */
    private static function meta(string $title, string $description, string $canonical, string $image, string $type, string $language, array $graph, array $sections): array
    {
        $name = config()->string('app.name');

        return [
            'title' => $title === '' || $title === $name ? $name : "{$title} - {$name}",
            'description' => $description,
            'canonical' => $canonical,
            'image' => url("/og/{$image}.png"),
            'imageAlt' => $title,
            'type' => $type,
            'locale' => $language === 'es' ? 'es_US' : 'en_US',
            'robots' => SearchIndexing::allowed() ? 'index, follow, max-image-preview:large' : 'noindex, nofollow',
            'jsonLd' => $graph,
            'sections' => $sections,
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function site(string $language): array
    {
        $home = url('/');
        $name = config()->string('app.name');

        return [
            ['@type' => 'Organization', '@id' => $home.'#organization', 'name' => $name, 'url' => $home, 'logo' => url('/og/logo.png')],
            ['@type' => 'WebSite', '@id' => $home.'#website', 'url' => $home, 'name' => $name, 'inLanguage' => ['en', 'es'], 'publisher' => ['@id' => $home.'#organization']],
        ];
    }

    /** @return array<string, mixed> */
    private static function webPage(string $url, string $title, string $description, string $language): array
    {
        return ['@type' => 'WebPage', '@id' => $url, 'url' => $url, 'name' => $title, 'description' => $description, 'inLanguage' => $language, 'isPartOf' => ['@id' => url('/').'#website']];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $trail
     * @return array<string, mixed>
     */
    private static function breadcrumbs(array $trail): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(static fn (array $step, int $i): array => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $step[1], 'item' => $step[0]], $trail, array_keys($trail)),
        ];
    }

    /**
     * @param  array<string, mixed>  $text
     * @return array<string, string>
     */
    private static function words(array $text, string $language, string $state): array
    {
        $chosen = is_array($text[$language] ?? null) ? $text[$language] : [];
        $english = is_array($text['en'] ?? null) ? $text['en'] : [];
        $out = [];
        foreach (array_unique([...array_keys($english), ...array_keys($chosen)]) as $key) {
            $value = $chosen[$key] ?? '';
            $value = is_string($value) && $value !== '' ? $value : ($english[$key] ?? '');
            if (is_string($value) && $value !== '') {
                $out[(string) $key] = str_replace('{state}', $state, $value);
            }
        }

        return $out;
    }

    /** @param  array<string, mixed>  $both */
    private static function pick(array $both, string $language): string
    {
        $value = $both[$language] ?? null;
        $value = is_string($value) && $value !== '' ? $value : ($both['en'] ?? '');

        return is_string($value) ? $value : '';
    }

    private static function absolute(string $href): string
    {
        return str_starts_with($href, '/') ? url($href) : $href;
    }

    private static function language(): string
    {
        return str_starts_with(app()->getLocale(), 'es') ? 'es' : 'en';
    }
}
