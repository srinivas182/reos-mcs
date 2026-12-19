<?php

declare(strict_types=1);

use App\Associations\SimulatedMembershipFeed;
use App\Authorization\Role;
use App\Enums\LicenceStatus;
use App\Enums\OrganisationType;
use App\Features\Flags;
use App\Integrations\IntegrationMode;
use App\Models\AssociationMember;
use App\Models\AuditEvent;
use App\Models\IntegrationSetting;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\CeNudge;
use App\Services\Tenancy\SingleSignOn;
use App\Sso\SsoProtocol;
use App\Sso\TestIdentityProvider;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

uses(RefreshDatabase::class);

/*
 * Association members (A18.1a, ADR 0088): synced from the membership system,
 * linked on sign-in with association credentials, and their CE.
 */

const TRA = 'http://texas-realtors.realpod.app';

function memberRecords(Organisation $tr): Collection
{
    return app(Tenancy::class)->asPlatform(fn () => AssociationMember::query()->where('organisation_id', $tr->id)->get());
}

/** Signs in through the association with the test identity provider (OIDC), as a member would. */
function associationSignIn(TestCase $test, string $email, string $name): TestResponse
{
    $toIdp = $test->get(TRA.'/sso/texas-realtors/start');
    for ($i = 0; $i < 6 && $toIdp->isRedirect() && ! str_contains((string) $toIdp->headers->get('Location'), '/sso-test-idp/'); $i++) {
        $toIdp = $test->get((string) $toIdp->headers->get('Location'));
    }
    parse_str((string) parse_url((string) $toIdp->headers->get('Location'), PHP_URL_QUERY), $query);
    $code = app(TestIdentityProvider::class)->issueCode($query, $email, $name);
    $back = $test->get($query['redirect_uri'].'?'.http_build_query(['code' => $code, 'state' => $query['state']]));
    for ($i = 0; $i < 6 && $back->isRedirect() && str_contains((string) $back->headers->get('Location'), '/sso/'); $i++) {
        $back = $test->get((string) $back->headers->get('Location'));
    }

    return $back;
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-23 10:00', 'America/Chicago'));
    IntegrationSetting::query()->updateOrCreate(['integration_id' => 'texas-realtors-membership'], ['mode' => IntegrationMode::Simulator]);
    $this->tr = Organisation::factory()->ofType(OrganisationType::Association)->create(['name' => 'Texas REALTORS®', 'slug' => 'texas-realtors']);
    $this->karen = User::factory()->withRole(Role::AssociationAdmin, $this->tr)->withTwoFactor()->create(['name' => 'Karen Webb', 'email' => Personas::email('karen.webb')]);
    $this->lone = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Lone Star Realty', 'slug' => 'lone-star']);
    $this->james = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'James Miller', 'email' => Personas::email('james.miller'), 'email_verified_at' => now()]);
    $sso = app(SingleSignOn::class);
    $sso->useTestProvider($this->tr, SsoProtocol::Oidc, $this->karen);
    $sso->recordTest($this->tr, true, $this->karen->email, $this->karen);
    $sso->enable($this->tr, $this->karen);
});

it('lets members sign in with association credentials (the done-when)', function () {
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/members/sync')->assertOk()
        ->assertJsonPath('data.source', 'simulator')->assertJsonPath('data.added', 19)->assertJsonPath('data.linked', 1);
    auth()->forgetGuards();

    // A new member: the account is created and linked to the record by the NRDS number the sign-in sent.
    associationSignIn($this, 'ava.nguyen@members.texasrealtors.example', 'Ava Nguyen')->assertRedirect(TRA.'/dashboard');
    $ava = User::query()->where('email', 'ava.nguyen@members.texasrealtors.example')->sole();
    $this->assertAuthenticatedAs($ava, 'web');
    $record = memberRecords($this->tr)->firstWhere('nrds_id', SimulatedMembershipFeed::nrdsFor($ava->email));
    expect($record->user_id)->toBe($ava->id)
        ->and(AuditEvent::query()->where('action', 'association.member_linked')->where('organisation_id', $this->tr->id)->exists())->toBeTrue();
    auth('web')->logout();

    // James already has REOS at Lone Star (outside the association): his record vouches for his verified email.
    $this->assertGuest('web');
    $back = associationSignIn($this, $this->james->email, 'James Miller');
    $back->assertSessionHasNoErrors()->assertRedirect(TRA.'/dashboard');
    $this->assertAuthenticatedAs($this->james, 'web');
    auth('web')->logout();

    $this->actingAs($this->karen, 'sanctum')->getJson('/api/v1/association/members?status=active')->assertOk()
        ->assertJsonPath('data.counts.linked', 2)->assertJsonPath('data.counts.suspended', 1)->assertJsonPath('data.last_sync.added', 19);
});

it('turns away suspended and dropped members, and drops those missing from a full import', function () {
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/members/sync')->assertOk();
    auth()->forgetGuards();

    // Noah Fisher is suspended in the membership system.
    associationSignIn($this, 'noah.fisher@members.texasrealtors.example', 'Noah Fisher')->assertRedirect()->assertSessionHasErrors('sign_in');
    $this->assertGuest();
    expect(User::query()->where('email', 'noah.fisher@members.texasrealtors.example')->exists())->toBeFalse();

    // A CSV with only two members: everyone else is dropped.
    $csv = "nrds_id,first_name,last_name,email,member_type,status\n".SimulatedMembershipFeed::nrdsFor('ava.nguyen@members.texasrealtors.example').",Ava,Nguyen,ava.nguyen@members.texasrealtors.example,realtor,active\n123456789,Rosa,Lima,,realtor,active\n";
    $this->actingAs($this->karen, 'sanctum')->post('/api/v1/association/members/import', ['file' => UploadedFile::fake()->createWithContent('members.csv', $csv)], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.source', 'csv')->assertJsonPath('data.added', 1)->assertJsonPath('data.dropped', 18);
    auth()->forgetGuards();
    associationSignIn($this, 'marcus.bell@members.texasrealtors.example', 'Marcus Bell')->assertSessionHasErrors('sign_in');

    // A bad file says which row.
    $this->actingAs($this->karen, 'sanctum')->post('/api/v1/association/members/import', ['file' => UploadedFile::fake()->createWithContent('m.csv', "nrds_id,first_name,last_name\nabc,A,B\n")], ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors(['file' => 'Row 2 needs an NRDS number, first name and last name.']);
});

it('previews an import with the same counts it then makes, keeping nothing until it runs (B20.2b)', function () {
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/members/sync')->assertOk();
    $members = fn (): array => app(Tenancy::class)->asPlatform(fn () => AssociationMember::query()->orderBy('id')->get(['nrds_id', 'status', 'first_name', 'user_id'])->toArray());
    $before = $members();
    $audits = app(Tenancy::class)->asPlatform(fn () => AuditEvent::query()->count());

    $csv = "nrds_id,first_name,last_name,email,member_type,status\n".SimulatedMembershipFeed::nrdsFor('ava.nguyen@members.texasrealtors.example').",Ava,Nguyen,ava.nguyen@members.texasrealtors.example,realtor,active\n123456789,Rosa,Lima,,realtor,active\n";
    $file = fn () => ['file' => UploadedFile::fake()->createWithContent('members.csv', $csv)];

    $this->actingAs($this->karen, 'sanctum')->post('/api/v1/association/members/import/preview', $file(), ['Accept' => 'application/json'])
        ->assertOk()->assertExactJson(['data' => ['added' => 1, 'updated' => 1, 'dropped' => 18, 'linked' => 0, 'total' => 2]]);
    expect($members())->toBe($before)->and(app(Tenancy::class)->asPlatform(fn () => AuditEvent::query()->count()))->toBe($audits);

    $this->actingAs($this->karen, 'sanctum')->post('/api/v1/association/members/import', $file(), ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.added', 1)->assertJsonPath('data.updated', 1)->assertJsonPath('data.dropped', 18)->assertJsonPath('data.linked', 0);

    // Only association admins preview their own members.
    $this->actingAs($this->james, 'sanctum')->post('/api/v1/association/members/import/preview', $file(), ['Accept' => 'application/json'])->assertNotFound();
});

it('shows member CE and nudges the members who are behind, once a week', function () {
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/members/sync')->assertOk();
    app(Tenancy::class)->asPlatform(fn () => Licence::query()->create([
        'user_id' => $this->james->id, 'state_code' => 'TX', 'type' => 'sales_agent', 'number' => '712345', 'status' => LicenceStatus::Active,
        'holder_name' => 'James Miller', 'licensed_on' => '2023-02-28', 'expires_on' => '2027-02-28', 'verified_by' => 'simulator', 'verified_at' => now(),
    ]));

    $this->actingAs($this->karen, 'sanctum')->getJson('/api/v1/association/member-ce')->assertOk()
        ->assertJsonPath('data.counts.behind', 1)->assertJsonPath('data.members.0.name', 'James Miller')->assertJsonPath('data.members.0.ce', 'behind');
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/member-ce/nudge')->assertOk()->assertJsonPath('data.sent', 1);
    Notification::assertSentTo($this->james, CeNudge::class);
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/member-ce/nudge')->assertOk()->assertJsonPath('data.sent', 0);

    // Another association's admin sees only their own members; agents get 404.
    $other = Organisation::factory()->ofType(OrganisationType::Association)->create(['slug' => 'other-assoc']);
    $omar = User::factory()->withRole(Role::AssociationAdmin, $other)->withTwoFactor()->create();
    $this->actingAs($omar, 'sanctum')->getJson('/api/v1/association/members')->assertOk()->assertJsonPath('data.total', 0);
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/association/members')->assertNotFound();
});

it('shows Members and Member CE on the web', function () {
    $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/members/sync')->assertOk();
    $this->actingAs($this->karen)->get('/association/members?q=ava')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/members')->where('board.total', 1));
    $this->actingAs($this->karen)->get('/association/member-ce')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/member-ce')->where('ce.counts.no_licence', 1));
});

// S23.13, B309: an association's "everyone" is its active members who sign in, not only role holders.
it('sends an association announcement to its signed-in active members', function () {
    $flags = app(Flags::class);
    $flag = $flags->flag('messages');
    $flag->forceFill(['stage' => 'everyone'])->save();
    $flags->changed($flag);
    $linked = User::factory()->count(2)->create();
    foreach ($linked as $i => $user) {
        AssociationMember::query()->create(['organisation_id' => $this->tr->id, 'nrds_id' => '10000'.$i, 'first_name' => 'M', 'last_name' => (string) $i, 'member_type' => 'realtor', 'status' => 'active', 'user_id' => $user->id, 'linked_at' => now(), 'synced_at' => now()]);
    }
    AssociationMember::query()->create(['organisation_id' => $this->tr->id, 'nrds_id' => '200000', 'first_name' => 'Gone', 'last_name' => 'Member', 'member_type' => 'realtor', 'status' => 'dropped', 'user_id' => $this->james->id, 'linked_at' => now(), 'synced_at' => now()]);

    $this->actingAs($this->karen)->withSession(['auth.password_confirmed_at' => time()])
        ->post('/announcements', ['title' => 'Legal Update I: hours are in your CE wallet', 'body' => 'Check your wallet.', 'roles' => [], 'teams' => [], 'states' => []])->assertRedirect()->assertSessionHasNoErrors();

    expect(DB::table('announcement_recipients')->pluck('user_id')->sort()->values()->all())->toBe($linked->pluck('id')->sort()->values()->all());
});
