<?php

declare(strict_types=1);

namespace App\Site;

use App\Authorization\Role;
use App\Models\SiteLead;
use App\Notifications\SiteLeadReceived;
use App\Services\Authorization\Memberships;
use Illuminate\Support\Facades\Notification;

/**
 * Contact and demo requests from the website (S22): saved for the
 * requests inbox and sent to every super admin.
 */
final readonly class SiteLeads
{
    public function __construct(private Memberships $memberships) {}

    /**
     * @param  array{topic: string, name: string, email: string, phone: string|null, organisation: string|null, audience: string|null, message: string}  $lead
     */
    public function receive(array $lead, string $locale): SiteLead
    {
        $saved = SiteLead::query()->create([...$lead, 'locale' => in_array($locale, SiteBlocks::LANGUAGES, true) ? $locale : 'en', 'status' => 'new']);

        Notification::send($this->memberships->holders(Role::SuperAdmin), new SiteLeadReceived($saved));

        return $saved;
    }
}
