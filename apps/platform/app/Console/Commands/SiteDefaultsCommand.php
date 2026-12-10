<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Site\SitePages;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Puts the default website pages in place (S22). Pages already saved are left as they are. */
#[Signature('reos:site:defaults')]
#[Description('Add any default website pages that are missing (S22)')]
final class SiteDefaultsCommand extends Command
{
    public function handle(SitePages $pages): int
    {
        $added = $pages->installDefaults();
        $this->info($added === [] ? 'Every default page is already in place.' : 'Added: '.implode(', ', $added).'.');

        return self::SUCCESS;
    }
}
