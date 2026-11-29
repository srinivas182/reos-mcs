<?php

declare(strict_types=1);

namespace App\Associations;

use App\Models\Organisation;

/**
 * Where an association's member records come from (A18.1a): its membership
 * system (NRDS, or the association's AMS), a CSV export, or the simulator.
 *
 * @phpstan-type FeedMember array{nrds_id: string, first_name: string, last_name: string, email: string|null, member_type: string, status: string, local_association: string|null, office_name: string|null, licence_number: string|null, joined_on: string|null, paid_through: string|null}
 */
interface MembershipFeed
{
    /** simulator, csv or api, for the sync record. */
    public function source(): string;

    /**
     * Every current member record. Records missing from a full feed are dropped.
     *
     * @return iterable<FeedMember>
     */
    public function members(Organisation $association): iterable;
}
