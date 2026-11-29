<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Resilience\DatabaseFingerprint;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Writes what the database holds to a file, before a backup or a drill
 * (B19.3, ADR 0099). `reos:dr:verify` checks a restored copy against it.
 */
#[Signature('reos:dr:fingerprint {--out= : The file to write; prints it when left out}')]
#[Description('Record each table\'s rows, highest id and latest change, to check a restore against (B19.3)')]
final class DrFingerprint extends Command
{
    public function handle(DatabaseFingerprint $fingerprint): int
    {
        $json = json_encode($fingerprint->take(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $out = $this->option('out');

        if (! is_string($out) || $out === '') {
            $this->line($json);

            return self::SUCCESS;
        }

        file_put_contents($out, $json."\n");
        $this->info("Fingerprint written to {$out}.");

        return self::SUCCESS;
    }
}
