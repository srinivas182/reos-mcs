<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\AssociationMember;
use App\Models\AuditEvent;
use App\Models\CeCompletion;
use App\Models\Organisation;
use App\Models\User;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * Association events with CE, programs, sponsorships and reports (A18.1b, ADR 0089).
 */

function linkedMember(Organisation $tr, string $name, string $status = 'active'): User
{
    $user = User::factory()->withRole(Role::Agent)->create(['name' => $name, 'email_verified_at' => now()]);
    [$first, $last] = explode(' ', $name, 2);
    app(Tenancy::class)->asPlatform(fn () => AssociationMember::query()->create([
        'organisation_id' => $tr->id, 'nrds_id' => (string) random_int(100000000, 199999999), 'first_name' => $first, 'last_name' => $last, 'email' => $user->email,
        'member_type' => 'realtor', 'status' => $status, 'user_id' => $user->id, 'linked_at' => now(), 'synced_at' => now(),
    ]));

    return $user;
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-23 10:00', 'America/Chicago'));
    $this->tr = Organisation::factory()->ofType(OrganisationType::Association)->create(['name' => 'Texas REALTORS®', 'slug' => 'texas-realtors']);
    $this->karen = User::factory()->withRole(Role::AssociationAdmin, $this->tr)->withTwoFactor()->create(['name' => 'Karen Webb']);
    $this->ava = linkedMember($this->tr, 'Ava Nguyen');
    $this->marcus = linkedMember($this->tr, 'Marcus Bell');
    $this->event = fn (array $extra = []) => $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/events', [
        'title' => 'Legal Update I at Winter Conference', 'format' => 'in_person', 'place' => 'Austin Convention Center', 'starts_at' => '2026-12-03T15:00:00Z', 'minutes' => 240,
        'ce_course_number' => 'TREC 40123', 'ce_hours' => 4, 'ce_course_code' => 'legal_update_1', ...$extra,
    ]);
});

it('puts an attended CE event in the member’s CE wallet', function () {
    $id = ($this->event)()->assertCreated()->json('data.id');

    $this->actingAs($this->ava, 'sanctum')->getJson('/api/v1/me/associations')->assertOk()
        ->assertJsonPath('data.0.name', 'Texas REALTORS®')->assertJsonPath('data.0.events.0.ce.hours', 4)->assertJsonPath('data.0.events.0.mine', null);
    foreach ([$this->ava, $this->marcus] as $member) {
        $this->actingAs($member, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk();
    }

    // Attendance waits for the event.
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => [$this->ava->id]])->assertUnprocessable()->assertJsonValidationErrors('event');
    $this->travelTo(CarbonImmutable::parse('2026-12-03 14:00', 'America/Chicago'));
    $this->actingAs($this->karen, 'sanctum')->getJson("/api/v1/association/events/{$id}/roster")->assertOk()->assertJsonCount(2, 'data');
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => [$this->ava->id]])->assertOk()
        ->assertJsonPath('data.attended', 1)->assertJsonPath('data.ce_issued', 1);

    $completion = CeCompletion::query()->where('user_id', $this->ava->id)->sole();
    expect($completion->source)->toBe('association_event')->and((float) $completion->hours)->toBe(4.0)->and($completion->course_code)->toBe('legal_update_1')
        ->and($completion->provider)->toBe('Texas REALTORS® (TREC 40123)')->and(CeCompletion::query()->where('user_id', $this->marcus->id)->exists())->toBeFalse();

    // Unticked by mistake: the completion goes; saving twice issues it once.
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => []])->assertOk();
    expect(CeCompletion::query()->where('user_id', $this->ava->id)->exists())->toBeFalse();
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => [$this->ava->id]])->assertOk();
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => [$this->ava->id]])->assertOk()->assertJsonPath('data.ce_issued', 0);
    expect(CeCompletion::query()->where('user_id', $this->ava->id)->count())->toBe(1);

    $this->actingAs($this->karen, 'sanctum')->getJson('/api/v1/association/reports')->assertOk()
        ->assertJsonPath('data.events.held', 1)->assertJsonPath('data.events.attended', 1)->assertJsonPath('data.events.ce_hours', 4)->assertJsonPath('data.members.sign_in_rate', 100);
    expect(AuditEvent::query()->where('action', 'association.event_attendance')->where('organisation_id', $this->tr->id)->count())->toBe(4);
});

it('keeps events and programs to active members, with seats and CE details together', function () {
    ($this->event)(['ce_hours' => null])->assertUnprocessable()->assertJsonValidationErrors('ce_hours');
    $id = ($this->event)(['capacity' => 1])->assertCreated()->json('data.id');
    $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk();
    $this->actingAs($this->marcus, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertUnprocessable()->assertJsonValidationErrors('event');

    $outsider = User::factory()->withRole(Role::Agent)->create();
    $dropped = linkedMember($this->tr, 'Noah Fisher', 'dropped');
    foreach ([$outsider, $dropped] as $who) {
        $this->actingAs($who, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertNotFound();
        $this->actingAs($who, 'sanctum')->getJson('/api/v1/me/associations')->assertOk()->assertJsonCount(0, 'data');
    }

    // Programs: join, completed by the association, closed to new members.
    $program = $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/programs', ['title' => 'New Agent Success Program', 'audience' => 'new_agents', 'starts_on' => '2027-01-11', 'ends_on' => '2027-04-05'])->assertCreated()->json('data.id');
    $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/programs/{$program}/enrolment")->assertOk();
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/programs/{$program}/completion", ['user_id' => $this->ava->id, 'completed' => true])->assertOk()->assertJsonPath('data.0.status', 'completed');
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/programs/{$program}/status", ['status' => 'closed'])->assertOk();
    $this->actingAs($this->marcus, 'sanctum')->postJson("/api/v1/me/associations/programs/{$program}/enrolment")->assertUnprocessable()->assertJsonValidationErrors('program');
    $this->actingAs($this->karen, 'sanctum')->getJson('/api/v1/association/programs')->assertOk()
        ->assertJsonPath('data.programs.0.completed', 1)->assertJsonPath('data.sponsorships.funded', false);

    // Another association can't touch these.
    $other = Organisation::factory()->ofType(OrganisationType::Association)->create(['slug' => 'other-assoc']);
    $omar = User::factory()->withRole(Role::AssociationAdmin, $other)->withTwoFactor()->create();
    $this->actingAs($omar, 'sanctum')->getJson("/api/v1/association/events/{$id}/roster")->assertNotFound();
    $this->actingAs($omar, 'sanctum')->getJson("/api/v1/association/programs/{$program}/enrolments")->assertNotFound();
});

it('shows events, programs, reports and the member page on the web', function () {
    ($this->event)()->assertCreated();
    $this->actingAs($this->karen)->get('/association/events')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/events')->has('events', 1));
    $this->actingAs($this->karen)->get('/association/programs')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/programs'));
    $this->actingAs($this->karen)->get('/association/reports')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/reports')->where('reports.members.active', 2));
    $this->actingAs($this->ava)->get('/my-association')->assertOk()->assertInertia(fn (Assert $page) => $page->component('association/mine')->has('associations.0.events', 1));
});
