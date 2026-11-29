<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Licences\Ce\CeReporting;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Hourly (A18.2): TREC's answer for every CE report REOS submitted that's still waiting. */
#[Signature('reos:ce:trec-status')]
#[Description('Read TREC\'s status for submitted CE reports (A18.2)')]
final class CheckTrecCeStatus extends Command
{
    public function handle(CeReporting $reporting): int
    {
        $this->info('Answered '.$reporting->checkAll().' reports.');

        return self::SUCCESS;
    }
}
