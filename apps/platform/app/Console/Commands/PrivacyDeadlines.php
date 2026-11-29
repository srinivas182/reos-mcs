<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Authorization\Role;
use App\Notifications\PrivacyDeadlinesDue;
use App\Services\Authorization\Memberships;
use App\Services\Privacy\PrivacyRequests;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/** Daily (B18.1a): REOS's super admins hear about privacy requests and appeals due within 7 days, or late. */
#[Signature('reos:privacy:deadlines')]
#[Description('Remind super admins of TDPSA requests and appeals due soon (B18.1a)')]
final class PrivacyDeadlines extends Command
{
    public function handle(PrivacyRequests $privacy, Memberships $memberships): int
    {
        $due = $privacy->dueSoon();

        if ($due->isEmpty()) {
            $this->info('Nothing due.');

            return self::SUCCESS;
        }

        $late = $due->filter(static fn ($r): bool => $r->overdue())->count();
        Notification::send($memberships->holders(Role::SuperAdmin), new PrivacyDeadlinesDue($due->count(), $late));
        $this->info("Due soon: {$due->count()}, late: {$late}.");

        return self::SUCCESS;
    }
}
