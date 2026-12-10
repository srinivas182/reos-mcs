<?php

declare(strict_types=1);

namespace App\Site;

/**
 * The kinds of section a website page is built from (S22, ADR 0114). Each
 * kind says which words it has (per language, with a length limit), which
 * settings it takes, and, for kinds with a list, what each item holds. The
 * editor and the validator both read this, so a section can only ever hold
 * what the public page knows how to show; there is no free HTML.
 *
 * @phpstan-type Setting 'href'|'icon'|'visual'|'buyer'|'tone'|'side'|'media'
 */
enum BlockType: string
{
    /** The page's opening: headline, intro, up to two buttons and a product picture. */
    case Hero = 'hero';
    /** The career path (candidate → licensed agent → broker) and the other doors in. */
    case Path = 'path';
    /** What you get, as a list of short points with icons. */
    case Features = 'features';
    /** One idea told beside a product picture, with a few points. */
    case Showcase = 'showcase';
    /** A few true numbers. */
    case Stats = 'stats';
    /** Live packages and plans from Plans and pricing, for one kind of buyer. */
    case Packages = 'packages';
    /** Questions and answers. */
    case Faq = 'faq';
    /** A closing call to action on the dark band. */
    case Cta = 'cta';
    /** The phone app and where to get it. */
    case App = 'app';
    /** Plain paragraphs (About, notes). */
    case Text = 'text';
    /** The contact and demo request form (its labels are the site's own). */
    case Contact = 'contact';

    /**
     * Words the section has, per language, with their longest length.
     *
     * @return array<string, int>
     */
    public function words(): array
    {
        return match ($this) {
            self::Hero => ['badge' => 80, 'title' => 120, 'intro' => 320, 'primary' => 40, 'secondary' => 40],
            self::Path, self::Features, self::Stats, self::Faq => ['title' => 120, 'intro' => 320],
            self::Showcase => ['title' => 120, 'intro' => 400, 'button' => 40],
            self::Packages => ['title' => 120, 'intro' => 320, 'empty' => 200],
            self::Cta => ['title' => 120, 'intro' => 320, 'primary' => 40, 'secondary' => 40],
            self::App => ['title' => 120, 'intro' => 320, 'soon' => 60],
            self::Text => ['title' => 120, 'body' => 4000],
            self::Contact => ['title' => 120, 'intro' => 320, 'success' => 200],
        };
    }

    /**
     * Settings on the section itself.
     *
     * @return array<string, Setting>
     */
    public function settings(): array
    {
        return match ($this) {
            // An uploaded photo (A22.3), when chosen, shows instead of the product picture.
            self::Hero => ['visual' => 'visual', 'image' => 'media', 'primary_href' => 'href', 'secondary_href' => 'href', 'tone' => 'tone'],
            self::Showcase => ['visual' => 'visual', 'image' => 'media', 'side' => 'side', 'button_href' => 'href', 'tone' => 'tone'],
            self::Packages => ['buyer' => 'buyer', 'tone' => 'tone'],
            self::Cta => ['primary_href' => 'href', 'secondary_href' => 'href'],
            self::Path, self::Features, self::Stats, self::Faq, self::Text => ['tone' => 'tone'],
            self::App, self::Contact => [],
        };
    }

    /**
     * Words on each item of the section's list; empty for kinds without one.
     *
     * @return array<string, int>
     */
    public function itemWords(): array
    {
        return match ($this) {
            self::Path => ['title' => 60, 'text' => 200, 'link' => 40],
            self::Features => ['title' => 80, 'text' => 240],
            self::Showcase => ['text' => 160],
            self::Stats => ['value' => 16, 'label' => 80],
            self::Faq => ['question' => 160, 'answer' => 800],
            default => [],
        };
    }

    /**
     * Settings on each item.
     *
     * @return array<string, Setting>
     */
    public function itemSettings(): array
    {
        return match ($this) {
            self::Path => ['href' => 'href', 'icon' => 'icon'],
            self::Features => ['icon' => 'icon'],
            default => [],
        };
    }

    public function maxItems(): int
    {
        return match ($this) {
            self::Path => 8,
            self::Features => 9,
            self::Showcase => 5,
            self::Stats => 4,
            self::Faq => 12,
            default => 0,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
