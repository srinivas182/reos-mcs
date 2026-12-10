<?php

declare(strict_types=1);

namespace App\Site;

use Illuminate\Support\Str;

/**
 * The website RealPod ships with (S22): which pages exist, which sections
 * each has and where their buttons go. The words come from the shared
 * translations (`siteDefaults.*` in packages/i18n), in English and Spanish,
 * so the defaults are translated and checked like every other screen. The
 * super admin can change everything after; "Reset to default" rebuilds a
 * page from here.
 *
 * @phpstan-import-type Block from SiteBlocks
 *
 * @phpstan-type Section array{0: string, 1: string, 2?: array<string, string>, 3?: list<array<string, string>>}
 * @phpstan-type PageSpec array{kind: string, key: string, sections: list<Section>}
 */
final class DefaultSite
{
    /**
     * slug => what the page is made of. A section is [type, key in the
     * copy, settings, item settings]; lists without item settings take their
     * length from the copy.
     *
     * @var array<string, PageSpec>
     */
    private const PAGES = [
        'home' => ['kind' => 'home', 'key' => 'home', 'sections' => [
            ['hero', 'hero', ['visual' => 'plat', 'primary_href' => '/get-started', 'secondary_href' => '/for/agents', 'tone' => 'blueprint']],
            ['path', 'path', ['tone' => 'plain'], [
                ['href' => '/for/candidates', 'icon' => 'graduation'],
                ['href' => '/for/agents', 'icon' => 'key'],
                ['href' => '/for/brokerages', 'icon' => 'building'],
                ['href' => '/for/schools', 'icon' => 'book'],
                ['href' => '/for/associations', 'icon' => 'users'],
                ['href' => '/for/service-providers', 'icon' => 'handshake'],
            ]],
            ['showcase', 'learn', ['visual' => 'lesson', 'side' => 'right', 'button_href' => '/pricing', 'tone' => 'blueprint']],
            ['showcase', 'grow', ['visual' => 'compliance', 'side' => 'left', 'button_href' => '/for/agents', 'tone' => 'plain']],
            ['showcase', 'lead', ['visual' => 'approvals', 'side' => 'right', 'button_href' => '/for/brokerages', 'tone' => 'blueprint']],
            ['stats', 'stats', ['tone' => 'ink']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['app', 'app'],
            ['cta', 'cta', ['primary_href' => '/#roles', 'secondary_href' => '/login']],
        ]],
        'for/candidates' => ['kind' => 'audience', 'key' => 'candidates', 'sections' => [
            ['hero', 'hero', ['visual' => 'lesson', 'primary_href' => '/get-started', 'secondary_href' => '/pricing', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'graduation'], ['icon' => 'sparkles'], ['icon' => 'calendar'], ['icon' => 'check'], ['icon' => 'globe'], ['icon' => 'handshake']]],
            ['showcase', 'showcase', ['visual' => 'readiness', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/get-started', 'secondary_href' => '/pricing']],
        ]],
        'for/agents' => ['kind' => 'audience', 'key' => 'agents', 'sections' => [
            ['hero', 'hero', ['visual' => 'compliance', 'primary_href' => '/sign-up/licensed_agent', 'secondary_href' => '/pricing', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'calendar'], ['icon' => 'shield'], ['icon' => 'sparkles'], ['icon' => 'message'], ['icon' => 'users'], ['icon' => 'handshake']]],
            ['showcase', 'showcase', ['visual' => 'today', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/sign-up/licensed_agent', 'secondary_href' => '/pricing']],
        ]],
        'for/brokerages' => ['kind' => 'audience', 'key' => 'brokerages', 'sections' => [
            ['hero', 'hero', ['visual' => 'approvals', 'primary_href' => '/sign-up/broker', 'secondary_href' => '/contact', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'badge'], ['icon' => 'calendar'], ['icon' => 'shield'], ['icon' => 'message'], ['icon' => 'chart'], ['icon' => 'building']]],
            ['showcase', 'showcase', ['visual' => 'recruiting', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/sign-up/broker', 'secondary_href' => '/contact']],
        ]],
        'for/schools' => ['kind' => 'audience', 'key' => 'schools', 'sections' => [
            ['hero', 'hero', ['visual' => 'classes', 'primary_href' => '/sign-up/instructor', 'secondary_href' => '/contact', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'sparkles'], ['icon' => 'calendar'], ['icon' => 'chart'], ['icon' => 'check'], ['icon' => 'briefcase'], ['icon' => 'globe']]],
            ['showcase', 'showcase', ['visual' => 'lesson', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/sign-up/instructor', 'secondary_href' => '/contact']],
        ]],
        'for/associations' => ['kind' => 'audience', 'key' => 'associations', 'sections' => [
            ['hero', 'hero', ['visual' => 'events', 'primary_href' => '/contact', 'secondary_href' => '/login', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'users'], ['icon' => 'calendar'], ['icon' => 'badge'], ['icon' => 'message'], ['icon' => 'chart'], ['icon' => 'building']]],
            ['showcase', 'showcase', ['visual' => 'compliance', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/contact', 'secondary_href' => '/login']],
        ]],
        'for/service-providers' => ['kind' => 'audience', 'key' => 'service-providers', 'sections' => [
            ['hero', 'hero', ['visual' => 'directory', 'primary_href' => '/sign-up/provider', 'secondary_href' => '/pricing', 'tone' => 'blueprint']],
            ['features', 'features', ['tone' => 'plain'], [['icon' => 'badge'], ['icon' => 'map'], ['icon' => 'message'], ['icon' => 'chart'], ['icon' => 'shield'], ['icon' => 'users']]],
            ['showcase', 'showcase', ['visual' => 'today', 'side' => 'left', 'tone' => 'blueprint']],
            ['faq', 'faq', ['tone' => 'plain']],
            ['cta', 'cta', ['primary_href' => '/sign-up/provider', 'secondary_href' => '/pricing']],
        ]],
        'about' => ['kind' => 'about', 'key' => 'about', 'sections' => [
            ['hero', 'hero', ['visual' => 'plat', 'tone' => 'blueprint']],
            ['text', 'story', ['tone' => 'plain']],
            ['features', 'values', ['tone' => 'blueprint'], [['icon' => 'shield'], ['icon' => 'globe'], ['icon' => 'sparkles'], ['icon' => 'key']]],
            ['cta', 'cta', ['primary_href' => '/contact', 'secondary_href' => '/#roles']],
        ]],
        'pricing' => ['kind' => 'pricing', 'key' => 'pricing', 'sections' => [
            ['hero', 'hero', ['visual' => 'none', 'tone' => 'blueprint']],
            ['packages', 'candidates', ['buyer' => 'candidate', 'tone' => 'plain']],
            ['packages', 'agents', ['buyer' => 'agent', 'tone' => 'blueprint']],
            ['packages', 'providers', ['buyer' => 'provider', 'tone' => 'plain']],
            ['faq', 'faq', ['tone' => 'blueprint']],
            ['cta', 'cta', ['primary_href' => '/contact', 'secondary_href' => '/get-started']],
        ]],
        'contact' => ['kind' => 'contact', 'key' => 'contact', 'sections' => [
            ['hero', 'hero', ['visual' => 'none', 'tone' => 'blueprint']],
            ['contact', 'form'],
        ]],
    ];

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::PAGES);
    }

    public static function has(string $slug): bool
    {
        return isset(self::PAGES[$slug]);
    }

    /**
     * A default page, ready to save or show.
     *
     * @return array{slug: string, kind: string, title: array{en: string, es: string}, description: array{en: string, es: string}, blocks: list<Block>}|null
     */
    public static function page(string $slug): ?array
    {
        $spec = self::PAGES[$slug] ?? null;
        if ($spec === null) {
            return null;
        }
        $base = 'siteDefaults.'.$spec['key'];
        $blocks = [];

        foreach ($spec['sections'] as $section) {
            $type = BlockType::from($section[0]);
            $prefix = "{$base}.{$section[1]}";
            $itemSettings = $section[3] ?? [];
            $count = $itemSettings !== [] ? count($itemSettings) : self::countItems("{$prefix}.items", $type);
            $items = [];

            for ($i = 0; $i < $count; $i++) {
                $items[] = [
                    'id' => (string) Str::uuid(),
                    'settings' => $itemSettings[$i] ?? [],
                    'text' => self::words("{$prefix}.items.".($i + 1), $type->itemWords()),
                ];
            }

            $blocks[] = [
                'id' => (string) Str::uuid(),
                'type' => $type->value,
                'hidden' => false,
                'settings' => $section[2] ?? [],
                'text' => self::words($prefix, $type->words()),
                'items' => $items,
            ];
        }

        return [
            'slug' => $slug,
            'kind' => $spec['kind'],
            'title' => self::both("{$base}.meta.title"),
            'description' => self::both("{$base}.meta.description"),
            'blocks' => SiteBlocks::clean($blocks),
        ];
    }

    /**
     * @param  array<string, int>  $fields
     * @return array{en: array<string, string>, es: array<string, string>}
     */
    private static function words(string $prefix, array $fields): array
    {
        $out = ['en' => [], 'es' => []];
        foreach ($fields as $field => $max) {
            $both = self::both("{$prefix}.{$field}");
            $out['en'][$field] = $both['en'];
            $out['es'][$field] = $both['es'];
        }

        return $out;
    }

    /** @return array{en: string, es: string} */
    private static function both(string $key): array
    {
        $out = [];
        foreach (['en', 'es'] as $language) {
            $value = __($key, [], $language);
            // A missing key comes back as itself: that field is simply empty by default.
            $out[$language] = is_string($value) && $value !== $key ? $value : '';
        }

        return ['en' => $out['en'], 'es' => $out['es']];
    }

    private static function countItems(string $prefix, BlockType $type): int
    {
        $first = array_key_first($type->itemWords());
        if ($first === null) {
            return 0;
        }
        $count = 0;
        while ($count < $type->maxItems() && __("{$prefix}.".($count + 1).".{$first}", [], 'en') !== "{$prefix}.".($count + 1).".{$first}") {
            $count++;
        }

        return $count;
    }
}
