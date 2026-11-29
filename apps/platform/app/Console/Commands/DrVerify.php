<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Resilience\DatabaseFingerprint;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Checks this database against a fingerprint taken from another copy (B19.3,
 * ADR 0099): after a restore, every table is there with at least the rows
 * and ids it had. `--exact` when the copy was restored from a backup taken
 * at the fingerprint.
 */
#[Signature('reos:dr:verify {fingerprint : The file reos:dr:fingerprint wrote} {--exact : Every count, id and change must match}')]
#[Description('Check a restored database against a fingerprint (B19.3)')]
final class DrVerify extends Command
{
    public function handle(DatabaseFingerprint $fingerprint): int
    {
        $path = $this->argument('fingerprint');
        $raw = is_file($path) ? file_get_contents($path) : false;
        $expected = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($expected) || ! isset($expected['tables'], $expected['migrations']) || ! is_array($expected['tables']) || ! is_int($expected['migrations'])) {
            $this->error('That isn\'t a fingerprint from reos:dr:fingerprint.');

            return self::FAILURE;
        }

        /** @var array{taken_at: string, database: string, migrations: int, tables: array<string, array{rows: int, max_id: int|null, latest: string|null}>} $expected */
        $actual = $fingerprint->take();
        $problems = $fingerprint->compare($expected, $actual, (bool) $this->option('exact'));

        if ($problems === []) {
            $this->info(sprintf('Restore checked: %d tables, %d rows, %d migrations.', count($actual['tables']), array_sum(array_column($actual['tables'], 'rows')), $actual['migrations']));

            return self::SUCCESS;
        }

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        return self::FAILURE;
    }
}
