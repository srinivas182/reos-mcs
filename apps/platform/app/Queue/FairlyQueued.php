<?php

declare(strict_types=1);

namespace App\Queue;

/** A heavy job that shares the workers fairly between tenants (A19.1). */
interface FairlyQueued
{
    /** Who the job runs for: `org:<id>` when it belongs to an organisation, else `user:<id>`. */
    public function fairKey(): string;
}
