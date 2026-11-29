<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Certification\CertificationSuite;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Runs the certification suite (B18.3): every connector against its simulator in CI, or one against a pilot account. */
#[Signature('reos:integrations:certify {integration? : One integration id} {--all : Every connector} {--level=simulator : simulator, sandbox or live} {--connection= : The pilot connection id, for sandbox or live}')]
#[Description('Certify integrations: connect, read, write back, webhooks and disconnect (B18.3)')]
final class CertifyIntegrations extends Command
{
    public function handle(CertificationSuite $suite): int
    {
        $integration = $this->argument('integration');
        $ids = $this->option('all') === true ? $suite->certifiable() : (is_string($integration) ? [$integration] : []);
        $level = (string) $this->option('level');
        $connection = $this->option('connection');

        if ($ids === []) {
            $this->error('Name an integration, or use --all.');

            return self::INVALID;
        }

        $failed = 0;

        foreach ($ids as $id) {
            $run = $suite->run($id, $level, null, is_numeric($connection) ? (int) $connection : null);
            $line = implode(' ', array_map(static fn (array $s): string => "{$s['step']}:{$s['outcome']}", $run->steps));
            $run->status === 'passed' ? $this->info("{$id} {$level} passed · {$line}") : $this->error("{$id} {$level} FAILED · {$line}");
            $failed += $run->status === 'passed' ? 0 : 1;
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
