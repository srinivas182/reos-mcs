<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Monitoring\LaunchReadiness;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Go or no-go for the pilot launch (C20.3, ADR 0104; docs/operations/launch.md).
 *
 *   php artisan reos:launch:check            the table, then GO or NO-GO
 *   php artisan reos:launch:check --json     for the go or no-go record
 *
 * It only reads production. Exits 1 on a no-go, so a deploy step can use it.
 */
#[Signature('reos:launch:check {--pilot= : Folder of pilot tenant files (default docs/pilot/tenants)} {--json : Print the checks as JSON}')]
#[Description('Say whether production is ready to launch, from its own state (C20.3)')]
final class LaunchCheck extends Command
{
    private const MARKS = ['pass' => '✔', 'warn' => '!', 'fail' => '✘'];

    public function handle(LaunchReadiness $readiness): int
    {
        $pilot = $this->option('pilot');
        $dir = is_string($pilot) && $pilot !== '' ? $pilot : base_path('../../docs/pilot/tenants');
        $checks = $readiness->checks(is_dir($dir) ? $dir : null);
        $verdict = LaunchReadiness::verdict($checks);

        if ($this->option('json')) {
            $this->line((string) json_encode(['checked_at' => now()->toIso8601String(), ...$verdict, 'checks' => $checks], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return $verdict['go'] ? self::SUCCESS : self::FAILURE;
        }

        $this->table(['', 'Area', 'Check', 'Found', 'Runbook'], array_map(static fn (array $c): array => [self::MARKS[$c['result']], $c['area'], $c['check'], $c['detail'], $c['runbook'] ?? ''], $checks));

        if ($verdict['go']) {
            $this->info('GO'.($verdict['warnings'] > 0 ? " ({$verdict['warnings']} warnings for the meeting to accept)" : ''));

            return self::SUCCESS;
        }

        $this->error("NO-GO: {$verdict['failed']} checks failed".($verdict['warnings'] > 0 ? ", {$verdict['warnings']} warnings" : ''));

        return self::FAILURE;
    }
}
