<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Rewards\PointsStatements;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** On the 1st: closes last month's points statement for every brokerage (B21.5). Safe to run again. */
#[Signature('reos:points:statements')]
#[Description("Close last month's points statements (B21.5)")]
final class PointsStatementsCommand extends Command
{
    public function handle(PointsStatements $statements): int
    {
        $this->info('Closed '.$statements->closeAll().' points statements.');

        return self::SUCCESS;
    }
}
