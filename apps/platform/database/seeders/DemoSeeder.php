<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Authorization\Membership;
use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Authorization\Memberships;
use Database\Seeders\Demo\DemoBilling;
use Database\Seeders\Demo\DemoCatalogue;
use Database\Seeders\Demo\DemoConnections;
use Database\Seeders\Demo\DemoConsents;
use Database\Seeders\Demo\DemoContacts;
use Database\Seeders\Demo\DemoContent;
use Database\Seeders\Demo\DemoGateways;
use Database\Seeders\Demo\DemoLicences;
use Database\Seeders\Demo\DemoListings;
use Database\Seeders\Demo\DemoMentoring;
use Database\Seeders\Demo\DemoMessages;
use Database\Seeders\Demo\DemoPayouts;
use Database\Seeders\Demo\DemoReleases;
use Database\Seeders\Demo\DemoRewards;
use Database\Seeders\Demo\DemoSessions;
use Database\Seeders\Demo\DemoStates;
use Database\Seeders\Demo\DemoTenantPlans;
use Database\Seeders\Demo\DemoTenants;
use Database\Seeders\Demo\DemoVirtualBroker;
use Database\Seeders\Demo\Journeys\DemoJourneys;
use Database\Seeders\Demo\Personas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Creates one verified login per role from the journey personas, with
 * their roles in their organisations.
 *
 * Safe to run repeatedly (it updates in place) and refuses to run in
 * production, because every demo account shares a known password.
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo personas must never be seeded in production.');
        }

        $password = Hash::make(config()->string('reos.demo_password'));
        $memberships = app(Memberships::class);

        foreach (Personas::all() as $persona) {
            $user = User::query()->updateOrCreate(
                ['email' => $persona->email],
                [
                    'name' => $persona->name,
                    'password' => $password,
                    'email_verified_at' => now(),
                ],
            );

            $organisation = $this->organisation($persona->organisation);
            $held = $memberships->of($user);

            foreach ($persona->roles() as $name) {
                $role = Role::from($name);

                if (! collect($held)->contains(static fn (Membership $m): bool => $m->is($role, $organisation->id))) {
                    $memberships->attach($user, $role, $organisation);
                }
            }
        }

        // Demo connections on the Simulator (B3.1): one syncing, one needing a reconnect.
        app(DemoConnections::class)->seed();
        // "Notify me" demand and a tool request (B3.2).
        app(DemoCatalogue::class)->seed();

        // Tenant details for the Tenants screens (A4.1b).
        app(DemoTenants::class)->seed();
        // States being prepared and waited for (screen 61), then licences (A5.1).
        app(DemoStates::class)->seed();
        // State licences, as on "My licences" (A5.1).
        app(DemoLicences::class)->seed();
        // REOS courses and the knowledge base, as on screen 63 (A5.3).
        app(DemoContent::class)->seed();
        // Plans, prices and a sponsor discount, as on screens 67 and 3 (B5.1).
        app(DemoBilling::class)->seed();
        app(DemoGateways::class)->seed();
        app(DemoPayouts::class)->seed();
        app(DemoTenantPlans::class)->seed();
        // Flags and a release, as on screen 70 (A6.2).
        app(DemoReleases::class)->seed();
        // What each persona agreed to (A6.3).
        app(DemoConsents::class)->seed();
        // Conversations at Lone Star Realty (B6.1).
        app(DemoMessages::class)->seed();
        // Sessions with Dr. Rachel Hughes and Dana Brooks (B6.3).
        app(DemoSessions::class)->seed();
        // James Miller's contacts from his CRM and phone, each person once (B7.1).
        app(DemoContacts::class)->seed();
        // Sample MLS listings, James and Dana linked to their HAR records (B10.1).
        app(DemoListings::class)->seed();
        // Lone Star Realty's sample policy manual for the virtual broker (A12.1).
        app(DemoVirtualBroker::class)->seed();
        // Lone Star Realty's mentor program: Dana Brooks is James Miller's mentor (A13.1a).
        app(DemoMentoring::class)->seed();
        // Goals and rewards (A13.3a): a brokerage bonus campaign and James's streak.
        app(DemoRewards::class)->seed();
        // Every role's journey filled in, linked across roles (S23.1).
        app(DemoJourneys::class)->seed();
    }

    private function organisation(string $name): Organisation
    {
        $type = Personas::organisations()[$name];

        if ($type === OrganisationType::Platform) {
            return Organisation::platform();
        }

        return Organisation::query()->firstOrCreate(['name' => $name, 'type' => $type]);
    }
}
