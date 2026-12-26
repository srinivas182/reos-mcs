<?php

declare(strict_types=1);

namespace App\Resilience;

use Illuminate\Support\Facades\DB;

/**
 * What a database holds, in a form two copies can be compared by (B19.3,
 * ADR 0099): each table's rows, highest id and latest change, plus the
 * migrations that ran.
 *
 * A restore drill takes one before the backup and checks the restored copy
 * against it: every table there, nothing missing, the schema at the same
 * migration. Run from Artisan, so it sees every tenant's rows (platform
 * scope); a backup taken by a role that row-level security filters would
 * fail this check, which is the point.
 *
 * @phpstan-type Table array{rows: int, max_id: int|null, latest: string|null}
 * @phpstan-type Fingerprint array{taken_at: string, database: string, migrations: int, tables: array<string, Table>}
 */
final class DatabaseFingerprint
{
    /**
     * Tables the running app writes all the time (caches, sessions, queues,
     * metrics). A live copy and its backup always differ here, and losing
     * them loses nothing anyone needs.
     */
    public const VOLATILE = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'health_checks', 'request_metrics', 'backup_runs', 'pulse_entries', 'pulse_aggregates', 'pulse_values'];

    /** @return Fingerprint */
    public function take(): array
    {
        $tables = [];
        $names = DB::select("select table_name as name from information_schema.tables where table_schema = current_schema() and table_type = 'BASE TABLE' order by table_name");

        foreach ($names as $row) {
            $name = is_string($row->name ?? null) ? $row->name : '';

            if ($name === '' || in_array($name, self::VOLATILE, true)) {
                continue;
            }

            $types = [];
            foreach (DB::select('select column_name as c, data_type as t from information_schema.columns where table_schema = current_schema() and table_name = ?', [$name]) as $column) {
                $types[is_string($column->c ?? null) ? $column->c : ''] = is_string($column->t ?? null) ? $column->t : '';
            }
            $columns = array_keys($types);
            // Only numbered ids grow; a UUID id says nothing about what's newest.
            $id = in_array($types['id'] ?? '', ['bigint', 'integer', 'smallint'], true) ? 'max("id")' : 'null';
            $latest = in_array('updated_at', $columns, true) ? 'max("updated_at")' : (in_array('created_at', $columns, true) ? 'max("created_at")' : 'null');
            // nosemgrep: reos.php.raw-sql-with-variables -- $name comes from information_schema, $id and $latest from fixed choices.
            $stats = DB::selectOne("select count(*) as rows, {$id} as max_id, {$latest} as latest from \"{$name}\"");
            $stats = is_object($stats) ? (array) $stats : [];

            $tables[$name] = [
                'rows' => is_numeric($stats['rows'] ?? null) ? (int) $stats['rows'] : 0,
                'max_id' => is_numeric($stats['max_id'] ?? null) ? (int) $stats['max_id'] : null,
                'latest' => is_string($stats['latest'] ?? null) ? $stats['latest'] : null,
            ];
        }

        $migrations = DB::table('migrations')->count();

        return [
            'taken_at' => now()->toIso8601String(),
            'database' => config()->string('database.connections.'.config()->string('database.default').'.database'),
            'migrations' => $migrations,
            'tables' => $tables,
        ];
    }

    /**
     * What's wrong with `$actual` as a copy of `$expected`: a missing table,
     * fewer rows, a lower highest id, or fewer migrations. With `$exact`, any
     * difference (a copy restored from that very backup must match).
     *
     * @param  Fingerprint  $expected
     * @param  Fingerprint  $actual
     * @return list<string>
     */
    public function compare(array $expected, array $actual, bool $exact = false): array
    {
        $problems = [];

        if ($actual['migrations'] < $expected['migrations'] || ($exact && $actual['migrations'] !== $expected['migrations'])) {
            $problems[] = "migrations: {$actual['migrations']}, expected {$expected['migrations']}";
        }

        foreach ($expected['tables'] as $name => $want) {
            $got = $actual['tables'][$name] ?? null;

            if ($got === null) {
                $problems[] = "{$name}: missing";

                continue;
            }

            if ($got['rows'] < $want['rows'] || ($exact && $got['rows'] !== $want['rows'])) {
                $problems[] = "{$name}: {$got['rows']} rows, expected {$want['rows']}";
            }

            if ($want['max_id'] !== null && ($got['max_id'] ?? 0) < $want['max_id']) {
                $problems[] = "{$name}: highest id {$got['max_id']}, expected {$want['max_id']}";
            }

            if ($exact && $got['latest'] !== $want['latest']) {
                $problems[] = "{$name}: latest change {$got['latest']}, expected {$want['latest']}";
            }
        }

        return $problems;
    }
}
