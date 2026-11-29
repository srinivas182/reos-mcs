<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\BackupRun;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Records a backup or a drill (B19.3, ADR 0099). The backup jobs call it when
 * they finish (AWS Backup's completion hook in production, `scripts/dr-drill.sh`
 * locally), so the "backup" alert knows when the last good copy was made.
 */
#[Signature('reos:backup:record
    {kind : database, files or drill}
    {--failed : The run failed}
    {--started= : When it started (ISO 8601); now when left out}
    {--size= : Bytes}
    {--location= : Where the copy is: a snapshot id or an S3 key, never a credential}
    {--detail= : JSON, such as a drill\'s {"rto_seconds": 600, "rpo_seconds": 120}}')]
#[Description('Record a backup or restore drill (B19.3)')]
final class BackupRecord extends Command
{
    public function handle(): int
    {
        $kind = $this->argument('kind');

        if (! in_array($kind, BackupRun::KINDS, true)) {
            $this->error('Kind must be one of: '.implode(', ', BackupRun::KINDS).'.');

            return self::FAILURE;
        }

        $detail = $this->option('detail');
        $decoded = is_string($detail) && $detail !== '' ? json_decode($detail, true) : null;

        if (is_string($detail) && $detail !== '' && ! is_array($decoded)) {
            $this->error('--detail must be a JSON object.');

            return self::FAILURE;
        }

        $started = $this->option('started');
        $size = $this->option('size');
        $location = $this->option('location');
        $now = CarbonImmutable::now();

        $run = BackupRun::query()->create([
            'kind' => $kind,
            'ok' => ! $this->option('failed'),
            'started_at' => is_string($started) && $started !== '' ? CarbonImmutable::parse($started) : $now,
            'finished_at' => $now,
            'size_bytes' => is_numeric($size) ? (int) $size : null,
            'location' => is_string($location) && $location !== '' ? mb_substr($location, 0, 300) : null,
            'detail' => $decoded,
        ]);

        $this->info("Recorded {$run->kind} run {$run->id} (".($run->ok ? 'ok' : 'failed').').');

        return self::SUCCESS;
    }
}
