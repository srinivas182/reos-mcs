<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Keeps the preview's integration settings through a demo reset (S23.19).
 *
 * The nightly reset rebuilds the database from the demo personas, which
 * would also wipe the keys entered in Super admin › Integrations (the
 * course lead's HeyGen account, for one). `save` copies the integration
 * modes and their keys, still encrypted with REOS_CREDENTIALS_KEY, to the
 * storage volume; `restore` puts them back after `migrate:fresh` and before
 * seeding, so the demo content is made with them.
 */
#[Signature('reos:preview:keep {action : save or restore}')]
#[Description('Keep integration settings and keys through a preview reset')]
final class PreviewKeepCommand extends Command
{
    private const FILE = 'preview-keep/integrations.json';

    private const TABLES = ['integration_settings', 'integration_credentials'];

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'save' => $this->save(),
            'restore' => $this->restore(),
            default => $this->fail('Use save or restore.'),
        };
    }

    private function save(): int
    {
        $rows = [];
        foreach (self::TABLES as $table) {
            $rows[$table] = DB::table($table)->get()->map(static fn (object $row): array => ['updated_by' => null, 'id' => null] + (array) $row)->all();
        }

        Storage::disk('local')->put(self::FILE, (string) json_encode($rows));
        $this->components->info('Kept '.count($rows['integration_credentials']).' integration key set(s) and '.count($rows['integration_settings']).' mode(s).');

        return self::SUCCESS;
    }

    private function restore(): int
    {
        $json = Storage::disk('local')->get(self::FILE);
        $rows = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($rows)) {
            $this->components->info('Nothing kept yet.');

            return self::SUCCESS;
        }

        foreach (self::TABLES as $table) {
            foreach (is_array($rows[$table] ?? null) ? $rows[$table] : [] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $row = array_diff_key($row, ['id' => true]);
                $row['updated_by'] = null;
                $keys = $table === 'integration_settings'
                    ? ['integration_id' => $row['integration_id']]
                    : ['integration_id' => $row['integration_id'], 'environment' => $row['environment']];
                DB::table($table)->updateOrInsert($keys, $row);
            }
        }

        $this->components->info('Integration settings and keys restored.');

        return self::SUCCESS;
    }
}
