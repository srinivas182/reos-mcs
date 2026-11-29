<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Associations\AssociationMembers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/** Nightly (A18.1a): every association's member records from its membership system. */
#[Signature('reos:association:sync')]
#[Description('Sync association members from the membership system (A18.1a)')]
final class SyncAssociationMembers extends Command
{
    public function handle(AssociationMembers $members): int
    {
        $this->info('Synced '.$members->syncAll().' associations.');

        return self::SUCCESS;
    }
}
