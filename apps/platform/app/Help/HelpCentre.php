<?php

declare(strict_types=1);

namespace App\Help;

use App\Authorization\Role;
use Illuminate\Support\Str;

/**
 * The help centre (B20.2a, ADR 0102): short articles by role, in English and
 * Spanish, that ship with the code they describe (resources/help).
 *
 * Each article is Markdown: a `#` title, a one-paragraph summary, then
 * `##` headings, paragraphs and lists, with **bold** for the names of
 * screens and buttons. Both the web and the phone get it as blocks, so
 * neither renders HTML.
 *
 * @phpstan-type Run array{text: string, bold: bool}
 * @phpstan-type Block array{type: 'heading', text: string}|array{type: 'paragraph', runs: list<Run>}|array{type: 'list', ordered: bool, items: list<list<Run>>}
 * @phpstan-type Summary array{slug: string, title: string, summary: string, roles: list<string>}
 * @phpstan-type Article array{slug: string, title: string, summary: string, roles: list<string>, blocks: list<Block>, related: list<Summary>}
 */
final class HelpCentre
{
    public const LOCALES = ['en', 'es'];

    /** @var array<string, array<string, array{slug: string, title: string, summary: string, roles: list<string>, body: string}>> */
    private array $loaded = [];

    public function __construct(private readonly string $root) {}

    /**
     * Articles for the role in use first, then everyone's, then the rest.
     *
     * @return array{mine: list<Summary>, others: list<Summary>}
     */
    public function index(?Role $role, string $locale): array
    {
        $mine = [];
        $others = [];

        foreach ($this->all($locale) as $article) {
            $for = $role !== null && in_array($role->value, $article['roles'], true);
            $summary = self::summary($article);
            if ($for || in_array('all', $article['roles'], true)) {
                $mine[] = $summary;
            } else {
                $others[] = $summary;
            }
        }

        // The role's own articles before the ones for everyone.
        usort($mine, static fn (array $a, array $b): int => (int) in_array('all', $a['roles'], true) <=> (int) in_array('all', $b['roles'], true));

        return ['mine' => $mine, 'others' => $others];
    }

    /**
     * Articles that have every word searched for, best first: a word in the
     * title counts most, then the summary, then the text. Accents and case
     * don't matter ("licencia" finds "Licencia").
     *
     * @return list<Summary>
     */
    public function search(string $query, string $locale): array
    {
        $words = array_values(array_filter(preg_split('/\s+/', self::fold($query)) ?: [], static fn (string $w): bool => mb_strlen($w) > 1));

        if ($words === []) {
            return [];
        }

        $scored = [];
        foreach ($this->all($locale) as $article) {
            [$title, $summary, $body] = [self::fold($article['title']), self::fold($article['summary']), self::fold($article['body'])];
            $score = 0;
            foreach ($words as $word) {
                $hit = (str_contains($title, $word) ? 3 : 0) + (str_contains($summary, $word) ? 2 : 0) + (str_contains($body, $word) ? 1 : 0);
                if ($hit === 0) {
                    continue 2;
                }
                $score += $hit;
            }
            $scored[] = [$score, self::summary($article)];
        }

        usort($scored, static fn (array $a, array $b): int => $b[0] <=> $a[0]);

        return array_slice(array_map(static fn (array $s): array => $s[1], $scored), 0, 10);
    }

    /** @return Article|null */
    public function article(string $slug, string $locale): ?array
    {
        $article = $this->all($locale)[$slug] ?? null;

        if ($article === null) {
            return null;
        }

        $related = array_values(array_filter(
            $this->all($locale),
            static fn (array $other): bool => $other['slug'] !== $slug && array_intersect(array_diff($other['roles'], ['all']), $article['roles']) !== [],
        ));

        return [
            ...self::summary($article),
            'blocks' => self::blocks($article['body']),
            'related' => array_map(self::summary(...), array_slice($related, 0, 3)),
        ];
    }

    /** @return list<string> The slugs in the index. */
    public function slugs(): array
    {
        return array_column($this->indexFile(), 'slug');
    }

    /** @return array<string, array{slug: string, title: string, summary: string, roles: list<string>, body: string}> */
    private function all(string $locale): array
    {
        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'en';

        if (isset($this->loaded[$locale])) {
            return $this->loaded[$locale];
        }

        $articles = [];
        foreach ($this->indexFile() as $entry) {
            $text = @file_get_contents("{$this->root}/{$locale}/{$entry['slug']}.md");
            if (! is_string($text)) {
                continue;
            }
            [$title, $summary, $body] = self::split($text);
            $articles[$entry['slug']] = ['slug' => $entry['slug'], 'title' => $title, 'summary' => $summary, 'roles' => $entry['roles'], 'body' => $body];
        }

        return $this->loaded[$locale] = $articles;
    }

    /** @return list<array{slug: string, roles: list<string>}> */
    private function indexFile(): array
    {
        $index = json_decode((string) @file_get_contents("{$this->root}/index.json"), true);
        $articles = is_array($index) && is_array($index['articles'] ?? null) ? $index['articles'] : [];

        $out = [];
        foreach ($articles as $entry) {
            if (is_array($entry) && is_string($entry['slug'] ?? null) && is_array($entry['roles'] ?? null)) {
                $out[] = ['slug' => $entry['slug'], 'roles' => array_values(array_filter($entry['roles'], is_string(...)))];
            }
        }

        return $out;
    }

    /**
     * "# Title", the first paragraph (the summary), then the rest.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private static function split(string $text): array
    {
        $parts = preg_split('/\R\s*\R/', trim($text)) ?: [];
        $title = trim((string) preg_replace('/^#\s+/', '', (string) array_shift($parts)));
        $summary = trim((string) array_shift($parts));

        return [$title, $summary, trim(implode("\n\n", $parts))];
    }

    /**
     * @param  array{slug: string, title: string, summary: string, roles: list<string>, body?: string}  $article
     * @return array{slug: string, title: string, summary: string, roles: list<string>}
     */
    private static function summary(array $article): array
    {
        return ['slug' => $article['slug'], 'title' => $article['title'], 'summary' => $article['summary'], 'roles' => $article['roles']];
    }

    /**
     * Headings, paragraphs and lists, with bold runs: the Markdown the
     * articles use.
     *
     * @return list<Block>
     */
    private static function blocks(string $body): array
    {
        $blocks = [];
        foreach (preg_split('/\R\s*\R/', trim($body)) ?: [] as $chunk) {
            $lines = preg_split('/\R/', trim($chunk)) ?: [];
            if (str_starts_with($lines[0] ?? '', '## ')) {
                $blocks[] = ['type' => 'heading', 'text' => trim(substr($lines[0], 3))];
                array_shift($lines);
                if ($lines === []) {
                    continue;
                }
            }
            $first = $lines[0] ?? '';
            $ordered = preg_match('/^\d+\.\s/', $first) === 1;
            if ($ordered || str_starts_with($first, '- ')) {
                $blocks[] = ['type' => 'list', 'ordered' => $ordered, 'items' => array_map(
                    static fn (string $line): array => self::runs((string) preg_replace('/^(\d+\.|-)\s+/', '', trim($line))),
                    array_values(array_filter($lines, static fn (string $l): bool => trim($l) !== '')),
                )];
            } else {
                $blocks[] = ['type' => 'paragraph', 'runs' => self::runs(implode(' ', array_map('trim', $lines)))];
            }
        }

        return $blocks;
    }

    /** @return list<Run> */
    private static function runs(string $text): array
    {
        $runs = [];
        foreach (preg_split('/(\*\*[^*]+\*\*)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $piece) {
            $bold = str_starts_with($piece, '**') && str_ends_with($piece, '**') && mb_strlen($piece) > 4;
            $runs[] = ['text' => $bold ? substr($piece, 2, -2) : $piece, 'bold' => $bold];
        }

        return $runs;
    }

    private static function fold(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }
}
