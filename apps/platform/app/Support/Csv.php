<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Every CSV RealPod hands out (S23.17, security review gap 6). A cell that
 * starts with =, +, -, @, a tab or a carriage return can run as a formula
 * when the file is opened in a spreadsheet ("CSV injection"), so it is
 * prefixed with an apostrophe and shows as plain text. Plain numbers,
 * negative ones included, are left as they are so totals still add up.
 */
final class Csv
{
    public static function cell(mixed $value): string
    {
        $text = is_scalar($value) ? (string) $value : '';

        if (is_int($value) || is_float($value) || preg_match('/^-?\d+(\.\d+)?$/', $text) === 1) {
            return $text;
        }

        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }

    /**
     * Writes one row with every cell made safe.
     *
     * @param  resource  $out
     * @param  array<array-key, mixed>  $cells
     */
    public static function row($out, array $cells): void
    {
        fputcsv($out, array_map(self::cell(...), array_values($cells)), escape: '');
    }
}
