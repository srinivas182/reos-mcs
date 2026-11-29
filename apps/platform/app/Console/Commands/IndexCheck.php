<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Every foreign key has an index (A19.1, ADR 0096). PostgreSQL doesn't add
 * one, and a missing one turns joins, RLS filters and deletes into full
 * scans. Runs in CI after the migrations.
 */
#[Signature('reos:db:index-check')]
#[Description('Fail when a foreign key has no index leading with its column (A19.1)')]
final class IndexCheck extends Command
{
    public function handle(): int
    {
        $problems = self::problems();

        if ($problems === []) {
            $this->info('Every foreign key has an index.');

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        return self::FAILURE;
    }

    /**
     * Each foreign key without an index (also read by the launch check, C20.3).
     *
     * @return list<string>
     */
    public static function problems(): array
    {
        if (DB::getDriverName() !== 'pgsql') {
            return [];
        }

        $missing = DB::select(<<<'SQL'
            select c.conrelid::regclass::text as table_name, a.attname as column_name
            from pg_constraint c
            join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
            where c.contype = 'f' and array_length(c.conkey, 1) = 1
              and not exists (select 1 from pg_index i where i.indrelid = c.conrelid and i.indkey[0] = c.conkey[1])
            order by 1, 2
            SQL);

        return array_map(static function (mixed $row): string {
            $table = is_object($row) && is_string($row->table_name ?? null) ? $row->table_name : '?';
            $column = is_object($row) && is_string($row->column_name ?? null) ? $row->column_name : '?';

            return "No index for the foreign key {$table}.{$column}: add one in its migration.";
        }, array_values($missing));
    }
}
