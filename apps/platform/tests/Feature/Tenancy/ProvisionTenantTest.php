<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\AssociationMember;
use App\Models\AuditEvent;
use App\Models\Invitation;
use App\Models\Organisation;
use App\Models\TenantDomain;
use App\Models\User;
use App\Notifications\InvitationSent;
use App\Services\Tenancy\TenantProvisioning;
use App\Tenancy\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/* Pilot tenants from a file (B20.2b, ADR 0103). */

/**
 * A tenant file and its CSVs in a folder of their own.
 *
 * @param  array<string, mixed>  $spec
 * @param  array<string, string>  $files
 */
function tenantFile(array $spec, array $files = []): string
{
    $dir = storage_path('framework/testing/provision-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($dir);
    foreach ($files as $name => $content) {
        File::put("{$dir}/{$name}", $content);
    }
    File::put("{$dir}/tenant.json", (string) json_encode($spec, JSON_UNESCAPED_UNICODE));

    return "{$dir}/tenant.json";
}

/** @return array<string, mixed> */
function associationSpec(array $overrides = []): array
{
    return [
        'name' => 'Gulf Coast REALTORS®',
        'type' => 'association',
        'plan' => 'association',
        'states' => ['TX'],
        'brand' => ['app_label' => 'Gulf Coast REALTORS®', 'email_from_name' => 'Gulf Coast REALTORS® on RealPod'],
        'domain' => 'learn.gulfcoastrealtors.org',
        'members' => 'members.csv',
        'invite' => [['role' => 'association_admin', 'file' => 'admins.csv']],
        ...$overrides,
    ];
}

/** @return array<string, string> */
function associationFiles(): array
{
    return [
        'members.csv' => "nrds_id,first_name,last_name,email,member_type,status\n146720915,Ava,Nguyen,ava.nguyen@example.com,realtor,active\n146720916,Rosa,Lima,,realtor,active\n146720917,Noah,Fisher,,realtor,suspended\n",
        'admins.csv' => "name,email\nKaren Wells,karen.wells@example.com\n",
    ];
}

function counts(): array
{
    return app(Tenancy::class)->asPlatform(fn () => [
        Organisation::query()->count(),
        AssociationMember::query()->count(),
        Invitation::query()->count(),
        TenantDomain::query()->count(),
        AuditEvent::query()->count(),
    ]);
}

beforeEach(function () {
    $this->ops = User::factory()->withRole(Role::SuperAdmin)->create(['email' => 'ops@realpod.app']);
});

it('previews a new tenant step by step, keeping nothing and sending nothing', function () {
    Notification::fake();
    $before = counts();

    $this->artisan('reos:tenants:provision', ['file' => tenantFile(associationSpec(), associationFiles()), '--as' => 'ops@realpod.app', '--dry-run' => true])
        ->expectsOutputToContain('Would create association "Gulf Coast REALTORS®" at gulf-coast-realtors.')
        ->expectsOutputToContain('Would update app_label, email_from_name')
        ->expectsOutputToContain('Would add learn.gulfcoastrealtors.org')
        ->expectsOutputToContain('Would add 3, update 0, drop 0, link 0; 2 active after')
        ->expectsOutputToContain('Would invite 1')
        ->expectsOutputToContain('Preview only: nothing was kept.')
        ->assertSuccessful();

    expect(counts())->toBe($before);
    Notification::assertNothingSent();
});

it('provisions it with the back office’s own services, audited as the super admin', function () {
    Notification::fake();

    $this->artisan('reos:tenants:provision', ['file' => tenantFile(associationSpec(), associationFiles()), '--as' => 'ops@realpod.app'])
        ->expectsOutputToContain('Created association "Gulf Coast REALTORS®"')
        ->expectsOutputToContain('Added learn.gulfcoastrealtors.org')
        ->expectsOutputToContain('Invited 1')
        ->assertSuccessful();

    $tenant = Organisation::query()->where('name', 'Gulf Coast REALTORS®')->sole();
    expect($tenant->type)->toBe(OrganisationType::Association)
        ->and($tenant->brand)->toMatchArray(['app_label' => 'Gulf Coast REALTORS®'])
        ->and(app(Tenancy::class)->asPlatform(fn () => AssociationMember::query()->where('organisation_id', $tenant->id)->count()))->toBe(3)
        ->and(app(Tenancy::class)->asPlatform(fn () => TenantDomain::query()->where('organisation_id', $tenant->id)->value('hostname')))->toBe('learn.gulfcoastrealtors.org');

    $actions = app(Tenancy::class)->asPlatform(fn () => AuditEvent::query()->where('organisation_id', $tenant->id)->pluck('actor_id', 'action')->all());
    expect(array_keys($actions))->toContain('tenant.created', 'brand.updated', 'domain.added', 'association.members_synced', 'invite.sent')
        ->and(array_unique(array_values($actions)))->toBe([$this->ops->id]);
    Notification::assertSentOnDemand(InvitationSent::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'karen.wells@example.com');
});

it('changes only what differs when a file runs again', function () {
    Notification::fake();
    $file = tenantFile(associationSpec(), associationFiles());
    $this->artisan('reos:tenants:provision', ['file' => $file, '--as' => 'ops@realpod.app'])->assertSuccessful();
    $before = counts();

    $this->artisan('reos:tenants:provision', ['file' => $file, '--as' => 'ops@realpod.app'])
        ->expectsOutputToContain('exists (#')
        ->expectsOutputToContain('Plan, states, features and limits match the file')
        ->expectsOutputToContain('learn.gulfcoastrealtors.org is added')
        ->expectsOutputToContain('Invited 0; skipped 1 invited')
        ->assertSuccessful();

    // Only the second member sync's own record and audit are new.
    [$orgs, $members, $invites, $domains] = counts();
    expect([$orgs, $members, $invites, $domains])->toBe(array_slice($before, 0, 4));
    Notification::assertSentOnDemandTimes(InvitationSent::class, 1);
});

it('provisions nothing when any step would fail', function () {
    Notification::fake();
    $before = counts();
    $spec = associationSpec(['domain' => 'gulf.realpod.app']);

    $this->artisan('reos:tenants:provision', ['file' => tenantFile($spec, associationFiles()), '--as' => 'ops@realpod.app'])
        ->expectsOutputToContain(__('domains.errors.reos'))
        ->expectsOutputToContain('Nothing was provisioned')
        ->assertFailed();

    expect(counts())->toBe($before);
    Notification::assertNothingSent();
});

it('says which seats, people and lines are the problem before anything runs', function () {
    $spec = [
        'name' => 'Bayou Realty', 'type' => 'brokerage', 'plan' => 'brokerage', 'states' => ['TX'], 'seats' => 1,
        'invite' => [['role' => 'agent', 'people' => ['Ana Torres, ana@example.com', 'Ben Ortiz, ben@example.com']]],
    ];

    $this->artisan('reos:tenants:provision', ['file' => tenantFile($spec), '--as' => 'ops@realpod.app', '--dry-run' => true])
        ->expectsOutputToContain('Invite agent')
        ->assertFailed();

    $spec['invite'][0]['people'][] = 'just a name';
    $spec['seats'] = 10;
    $this->artisan('reos:tenants:provision', ['file' => tenantFile($spec), '--as' => 'ops@realpod.app', '--dry-run' => true])
        ->expectsOutputToContain('1 lines have no email or phone: just a name')
        ->assertFailed();
});

it('refuses a file with unknown settings, missing files or the wrong person', function () {
    $this->artisan('reos:tenants:provision', ['file' => tenantFile([...associationSpec(), 'colour' => 'blue', 'members' => 'missing.csv']), '--as' => 'ops@realpod.app', '--dry-run' => true])
        ->expectsOutputToContain("colour isn't a tenant setting.")
        ->expectsOutputToContain("Can't read missing.csv next to the tenant file.")
        ->assertFailed();

    $brokerage = ['name' => 'Bayou Realty', 'type' => 'brokerage', 'plan' => 'brokerage', 'states' => ['TX'], 'members' => 'members.csv'];
    $this->artisan('reos:tenants:provision', ['file' => tenantFile($brokerage, associationFiles()), '--as' => 'ops@realpod.app', '--dry-run' => true])
        ->expectsOutputToContain('members:')
        ->assertFailed();

    $broker = User::factory()->withRole(Role::Broker)->create(['email' => 'linda@example.com']);
    $this->artisan('reos:tenants:provision', ['file' => tenantFile(associationSpec(), associationFiles()), '--as' => $broker->email, '--dry-run' => true])
        ->expectsOutputToContain("linda@example.com isn't a RealPod super admin.")
        ->assertFailed();
    $this->artisan('reos:tenants:provision', ['file' => tenantFile(associationSpec(), associationFiles()), '--dry-run' => true])
        ->expectsOutputToContain('--as=')
        ->assertFailed();
});

it('ships pilot files that are valid once their people files are next to them', function () {
    $provisioning = app(TenantProvisioning::class);

    foreach (glob(base_path('../../docs/pilot/tenants/*.json')) ?: [] as $path) {
        $json = json_decode((string) file_get_contents($path), true);
        $csvs = array_filter([...array_column($json['invite'] ?? [], 'file'), $json['members'] ?? null]);
        $copy = tenantFile($json, array_fill_keys($csvs, "name,email\n"));

        expect($provisioning->read($copy)['spec']['name'])->toBe($json['name']);
    }

    expect(glob(base_path('../../docs/pilot/tenants/*.json')))->toHaveCount(3);
});
