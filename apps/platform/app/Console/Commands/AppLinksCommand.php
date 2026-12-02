<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Mobile\AppLinksCheck;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Checks the universal link and App Link files on realpod.app and a tenant address (C21.6). */
#[Signature('reos:mobile:app-links {--host=* : Addresses to check (default: the base domain and a tenant on it)}')]
#[Description('Check the files that let invite links open the app (C21.6)')]
final class AppLinksCommand extends Command
{
    public function handle(AppLinksCheck $check): int
    {
        /** @var list<string> $hosts */
        $hosts = array_values(array_filter((array) $this->option('host'), 'is_string'));
        $result = $check->run($hosts === [] ? null : $hosts);

        foreach ($result['notes'] as $note) {
            $result['result'] === 'fail' ? $this->error($note) : ($result['result'] === 'warn' ? $this->warn($note) : $this->info($note));
        }

        return $result['result'] === 'fail' ? self::FAILURE : self::SUCCESS;
    }
}
