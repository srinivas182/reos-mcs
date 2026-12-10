<?php

declare(strict_types=1);

namespace App\Site;

use App\Billing\Buyer;
use App\Models\SiteMedia;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Checks and tidies a page's sections before they are saved (S22, ADR 0114).
 *
 * A section is:
 *   {id, type, hidden, settings: {…}, text: {en: {…}, es: {…}},
 *    items: [{id, settings: {…}, text: {en: {…}, es: {…}}}]}
 *
 * Only the words and settings its type declares are kept; words are plain
 * text (no HTML), trimmed and length-limited; links are site paths or
 * https addresses. Anything else is refused with a message naming the
 * section and field, so the editor can point at it.
 *
 * @phpstan-type Words array<string, string>
 * @phpstan-type Item array{id: string, settings: array<string, mixed>, text: array{en: Words, es: Words}}
 * @phpstan-type Block array{id: string, type: string, hidden: bool, settings: array<string, mixed>, text: array{en: Words, es: Words}, items: list<Item>}
 */
final class SiteBlocks
{
    public const LANGUAGES = ['en', 'es'];

    /** Icons a feature or path item can show (the web maps each to a Lucide icon). */
    public const ICONS = ['book', 'sparkles', 'shield', 'chart', 'users', 'calendar', 'message', 'badge', 'graduation', 'building', 'handshake', 'phone', 'globe', 'clock', 'key', 'map', 'briefcase', 'check'];

    /** Product pictures drawn by the site itself (no stock photos needed). */
    public const VISUALS = ['plat', 'lesson', 'readiness', 'compliance', 'today', 'approvals', 'recruiting', 'classes', 'events', 'directory', 'none'];

    /** Section backgrounds: plain page, blueprint paper, or the dark ink band. */
    public const TONES = ['plain', 'blueprint', 'ink'];

    public const SIDES = ['left', 'right'];

    /** Sections a page can hold at most, so one save can't grow without limit. */
    public const MAX_BLOCKS = 30;

    /**
     * @param  mixed  $blocks  As sent by the editor (or written by the defaults).
     * @return list<Block>
     *
     * @throws ValidationException
     */
    public static function clean(mixed $blocks): array
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            self::fail('blocks', 'site.errors.blocks');
        }
        if (count($blocks) > self::MAX_BLOCKS) {
            self::fail('blocks', 'site.errors.tooMany', ['max' => self::MAX_BLOCKS]);
        }

        $clean = [];
        foreach ($blocks as $index => $block) {
            $clean[] = self::block($block, "blocks.{$index}");
        }

        return $clean;
    }

    /**
     * @return Block
     */
    private static function block(mixed $block, string $path): array
    {
        if (! is_array($block)) {
            self::fail($path, 'site.errors.blocks');
        }
        $type = BlockType::tryFrom(is_string($block['type'] ?? null) ? $block['type'] : '');
        if ($type === null) {
            self::fail("{$path}.type", 'site.errors.type');
        }

        $items = [];
        if ($type->maxItems() > 0) {
            $given = $block['items'] ?? [];
            if (! is_array($given) || ! array_is_list($given)) {
                self::fail("{$path}.items", 'site.errors.blocks');
            }
            if (count($given) > $type->maxItems()) {
                self::fail("{$path}.items", 'site.errors.tooManyItems', ['max' => $type->maxItems()]);
            }
            foreach ($given as $i => $item) {
                if (! is_array($item)) {
                    self::fail("{$path}.items.{$i}", 'site.errors.blocks');
                }
                $items[] = [
                    'id' => self::id($item['id'] ?? null),
                    'settings' => self::settings($item['settings'] ?? [], $type->itemSettings(), "{$path}.items.{$i}.settings"),
                    'text' => self::text($item['text'] ?? [], $type->itemWords(), "{$path}.items.{$i}.text"),
                ];
            }
        }

        return [
            'id' => self::id($block['id'] ?? null),
            'type' => $type->value,
            'hidden' => ($block['hidden'] ?? false) === true,
            'settings' => self::settings($block['settings'] ?? [], $type->settings(), "{$path}.settings"),
            'text' => self::text($block['text'] ?? [], $type->words(), "{$path}.text"),
            'items' => $items,
        ];
    }

    private static function id(mixed $id): string
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9\-]{6,40}$/', $id) === 1 ? $id : (string) Str::uuid();
    }

    /**
     * @param  array<string, int>  $fields
     * @return array{en: Words, es: Words}
     */
    private static function text(mixed $text, array $fields, string $path): array
    {
        $text = is_array($text) ? $text : [];
        $out = ['en' => [], 'es' => []];

        foreach (self::LANGUAGES as $language) {
            $words = is_array($text[$language] ?? null) ? $text[$language] : [];
            foreach ($fields as $field => $max) {
                $value = $words[$field] ?? '';
                if (! is_string($value)) {
                    self::fail("{$path}.{$language}.{$field}", 'site.errors.text');
                }
                // Plain text only: tags are removed, line breaks kept (paragraphs in Text sections).
                $value = trim(strip_tags(str_replace("\r\n", "\n", $value)));
                if (mb_strlen($value) > $max) {
                    self::fail("{$path}.{$language}.{$field}", 'site.errors.tooLong', ['max' => $max]);
                }
                $out[$language][$field] = $value;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $declared
     * @return array<string, mixed>
     */
    private static function settings(mixed $settings, array $declared, string $path): array
    {
        $settings = is_array($settings) ? $settings : [];
        $out = [];

        foreach ($declared as $name => $kind) {
            $value = $settings[$name] ?? null;
            if ($value === null || $value === '') {
                $out[$name] = null;

                continue;
            }
            $ok = is_string($value) && match ($kind) {
                'href' => self::isLink($value),
                'icon' => in_array($value, self::ICONS, true),
                'visual' => in_array($value, self::VISUALS, true),
                'buyer' => in_array($value, Buyer::values(), true),
                'tone' => in_array($value, self::TONES, true),
                'side' => in_array($value, self::SIDES, true),
                'media' => ctype_digit($value) && SiteMedia::query()->whereKey((int) $value)->exists(),
                default => false,
            };
            if (! $ok) {
                self::fail("{$path}.{$name}", 'site.errors.setting');
            }
            $out[$name] = $value;
        }

        return $out;
    }

    /** A path on this site (/for/agents, /#roles) or a secure address elsewhere. */
    public static function isLink(string $value): bool
    {
        if (mb_strlen($value) > 300 || preg_match('/\s/', $value) === 1) {
            return false;
        }
        if (str_starts_with($value, '/')) {
            return ! str_starts_with($value, '//');
        }

        return str_starts_with($value, 'https://') && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param  array<string, int|string>  $replace
     */
    private static function fail(string $field, string $key, array $replace = []): never
    {
        throw ValidationException::withMessages([$field => __($key, $replace)]);
    }
}
