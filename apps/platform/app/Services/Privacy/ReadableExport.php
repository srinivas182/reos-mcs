<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use Illuminate\Support\Str;

/**
 * "Download my data" as a page anyone can open (S23.11): the same export as
 * the data file, laid out as headings, lists and tables in one HTML file
 * that opens in any browser on any device and prints to PDF.
 */
final class ReadableExport
{
    /** @param  array<mixed>  $data */
    public static function html(array $data, string $title, string $intro): string
    {
        $body = self::section($data, 2);
        $lang = e(app()->getLocale());
        $title = e($title);
        $intro = e($intro);

        return <<<HTML
<!DOCTYPE html>
<html lang="{$lang}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$title}</title>
<style>
body { font: 16px/1.55 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #1a1d24; max-width: 60rem; margin: 2rem auto; padding: 0 1rem; }
h1 { font-size: 1.75rem; margin-bottom: .25rem; }
h2 { font-size: 1.3rem; margin-top: 2rem; border-bottom: 1px solid #d5d9e2; padding-bottom: .25rem; }
h3, h4, h5, h6 { font-size: 1.05rem; margin-top: 1.25rem; }
dl { display: grid; grid-template-columns: minmax(10rem, 16rem) 1fr; gap: .25rem 1rem; }
dt { font-weight: 600; } dd { margin: 0; overflow-wrap: anywhere; }
table { border-collapse: collapse; width: 100%; margin: .5rem 0; font-size: .95rem; }
th, td { border: 1px solid #d5d9e2; padding: .4rem .5rem; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
th { background: #f2f4f8; }
.muted { color: #5b6272; }
@media print { body { margin: 0; } }
</style>
</head>
<body>
<h1>{$title}</h1>
<p class="muted">{$intro}</p>
{$body}
</body>
</html>
HTML;
    }

    /** @param  array<mixed>  $data */
    private static function section(array $data, int $level): string
    {
        $out = '';
        $plain = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                if ($plain !== []) {
                    $out .= self::pairs($plain);
                    $plain = [];
                }
                $h = min(6, $level);
                $out .= '<h'.$h.'>'.e(self::label($key)).'</h'.$h.'>';
                $out .= array_is_list($value) ? self::list($value, $level + 1) : self::section($value, $level + 1);
            } else {
                $plain[$key] = $value;
            }
        }

        return $out.($plain !== [] ? self::pairs($plain) : '');
    }

    /** @param  array<mixed>  $pairs */
    private static function pairs(array $pairs): string
    {
        $out = '<dl>';
        foreach ($pairs as $key => $value) {
            $out .= '<dt>'.e(self::label($key)).'</dt><dd>'.e(self::text($value)).'</dd>';
        }

        return $out.'</dl>';
    }

    /** @param  list<mixed>  $items */
    private static function list(array $items, int $level): string
    {
        if ($items === []) {
            return '<p class="muted">'.e((string) __('privacy.readable.none')).'</p>';
        }

        // Rows of plain values: one table.
        $rows = array_filter($items, static fn (mixed $i): bool => is_array($i) && ! array_is_list($i) && array_filter($i, is_array(...)) === []);

        if (count($rows) === count($items)) {
            $columns = array_values(array_unique(array_merge(...array_map(array_keys(...), $rows))));
            $out = '<table><thead><tr>';
            foreach ($columns as $c) {
                $out .= '<th scope="col">'.e(self::label($c)).'</th>';
            }
            $out .= '</tr></thead><tbody>';
            foreach ($rows as $row) {
                $out .= '<tr>';
                foreach ($columns as $c) {
                    $out .= '<td>'.e(self::text($row[$c] ?? null)).'</td>';
                }
                $out .= '</tr>';
            }

            return $out.'</tbody></table>';
        }

        $out = '<ul>';
        foreach ($items as $item) {
            $out .= '<li>'.(is_array($item) ? self::section($item, $level) : e(self::text($item))).'</li>';
        }

        return $out.'</ul>';
    }

    private static function label(int|string $key): string
    {
        return is_int($key) ? '#'.($key + 1) : Str::ucfirst(str_replace('_', ' ', Str::snake($key)));
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            $value === null => '—',
            is_bool($value) => (string) __($value ? 'privacy.readable.yes' : 'privacy.readable.no'),
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
