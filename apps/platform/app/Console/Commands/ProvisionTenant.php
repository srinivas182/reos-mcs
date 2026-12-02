<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Tenancy\TenantProvisioning;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;

/**
 * Provisions a pilot tenant from its file (B20.2b, ADR 0103; docs/pilot).
 *
 *   php artisan reos:tenants:provision docs/pilot/tenants/texas-realtors.json --as=ops@realpod.app --dry-run
 *
 * --dry-run shows each step and keeps nothing. Without it, the same preview
 * runs first and the tenant is provisioned only if every step can be done.
 * Running a file again changes only what's different.
 */
#[Signature('reos:tenants:provision {file : The tenant file (JSON)} {--as= : The super admin doing it (their email), for the audit log} {--dry-run : Show what would happen, and keep nothing}')]
#[Description('Provision a pilot tenant from its file, or preview it (B20.2b)')]
final class ProvisionTenant extends Command
{
    private const MARKS = ['same' => '·', 'change' => '+', 'warn' => '!', 'fail' => '✘'];

    public function handle(TenantProvisioning $provisioning): int
    {
        $as = $this->option('as');
        $actor = is_string($as) && $as !== '' ? User::query()->whereRaw('lower(email) = ?', [mb_strtolower($as)])->first() : null;

        if ($actor === null) {
            $this->error('Say who is doing this with --as=<super admin email>.');

            return self::FAILURE;
        }

        $preview = (bool) $this->option('dry-run');

        if ($preview) {
            // Belt and braces: previews send nothing, and nothing queued may leave either.
            Notification::fake();
            Queue::fake();
        }

        try {
            ['spec' => $spec, 'dir' => $dir] = $provisioning->read((string) $this->argument('file'));

            if (! $preview) {
                $this->line('Checking the file first…');
            }

            $steps = $provisioning->run($spec, $dir, $actor, $preview);
        } catch (ValidationException $e) {
            $this->error('The tenant file has problems:');
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $this->line("  {$field}: {$message}");
                }
            }

            return self::FAILURE;
        }

        $this->table(['', 'Step', 'Result'], array_map(static fn (array $s): array => [self::MARKS[$s['outcome']], $s['step'], $s['detail']], $steps));
        $failed = array_filter($steps, static fn (array $s): bool => $s['outcome'] === 'fail') !== [];

        if ($failed) {
            $this->error($preview ? 'Fix the steps marked ✘, then preview again.' : 'Nothing was provisioned: fix the steps marked ✘ and run it again.');

            return self::FAILURE;
        }

        $this->info($preview ? 'Preview only: nothing was kept. Run it again without --dry-run to provision.' : "Provisioned \"{$spec['name']}\".");

        return self::SUCCESS;
    }
}
