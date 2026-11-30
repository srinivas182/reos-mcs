<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Brokerage\WorkingHours;
use App\Coordinators\DealShares;
use App\Enums\OrganisationType;
use App\Models\AuditEvent;
use App\Models\Deal;
use App\Models\DealShare;
use App\Models\Organisation;
use App\Models\ProviderCategory;
use App\Models\ProviderProfile;
use App\Models\ProviderRequest;
use App\Models\User;
use App\Notifications\ApprovalOverdue;
use App\Notifications\CoordinatorShareDecided;
use App\Notifications\CoordinatorShareRequested;
use App\Notifications\DealShared;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/* Coordinator requests in the approvals queue (A21.1, ADR 0105). */

function approvalCoordinator(string $name, User $agent): User
{
    $user = User::factory()->withRole(Role::Provider)->create(['name' => $name]);
    $profile = ProviderProfile::query()->create([
        'user_id' => $user->id, 'provider_category_id' => ProviderCategory::query()->where('key', 'transaction-coordinator')->value('id'),
        'status' => ProviderProfile::LIVE, 'live_at' => now(), 'tier' => 'pro', 'business_name' => 'Brooks Closings', 'welcomed_at' => now(),
    ]);
    ProviderRequest::query()->create([
        'uuid' => (string) Str::uuid7(), 'provider_profile_id' => $profile->id, 'provider_id' => $user->id, 'agent_id' => $agent->id,
        'provider_category_id' => $profile->provider_category_id, 'status' => ProviderRequest::ACCEPTED, 'initiated_by' => 'provider',
        'expires_at' => now()->addDays(14), 'responded_at' => now(),
    ]);

    return $user;
}

function approvalDeal(User $agent, Organisation $org, string $property): Deal
{
    return Deal::query()->create([
        'uuid' => (string) Str::uuid7(), 'user_id' => $agent->id, 'organisation_id' => $org->id, 'source' => 'reos', 'property' => $property, 'city' => 'Katy',
        'side' => 'buy', 'stage' => 'under_contract', 'price' => 425000, 'parties' => [], 'documents' => [['name' => 'Inspection report', 'status' => 'missing', 'url' => null]],
    ]);
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00:00', WorkingHours::TIMEZONE));
    $this->lone = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Lone Star Realty', 'states' => ['TX']]);
    $this->okoye = Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Okoye Team', 'parent_id' => $this->lone->id]);
    // Linda is the designated broker (she set the brokerage up); Ana is an office admin.
    $this->linda = User::factory()->withRole(Role::Broker, $this->lone)->withTwoFactor()->create(['name' => 'Linda Park']);
    $this->ana = User::factory()->withRole(Role::Broker, $this->lone)->withTwoFactor()->create(['name' => 'Ana Office']);
    $this->ade = User::factory()->withRole(Role::Broker, $this->okoye)->withTwoFactor()->create(['name' => 'Ade Okoye']);
    $this->james = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'James Miller']);
    $this->priya = User::factory()->withRole(Role::Agent, $this->okoye)->create(['name' => 'Priya Shah']);
    $this->tina = approvalCoordinator('Tina Brooks', $this->james);
    $this->deal = approvalDeal($this->james, $this->lone, '1302 Live Oak St');
    $this->turnOn = fn (bool $on = true) => $this->actingAs($this->linda, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['coordinator_approval' => $on])->assertOk();
    $this->shareAs = fn (User $agent, Deal $deal, User $tc) => $this->actingAs($agent, 'sanctum')
        ->postJson("/api/v1/deals/{$deal->uuid}/coordinators", ['coordinator_id' => $tc->id, 'switches' => ['parties' => true]])->assertCreated();
});

it('holds James’s share for Linda, and Tina sees it only once she approves (the done-when)', function () {
    ($this->turnOn)()->assertJsonPath('data.coordinator_approval', true);

    $id = ($this->shareAs)($this->james, $this->deal, $this->tina)->assertJsonPath('data.status', 'pending')->json('data.id');
    Notification::assertNotSentTo($this->tina, DealShared::class);
    Notification::assertSentTo($this->linda, CoordinatorShareRequested::class, fn ($n) => str_contains($n->inbox($this->linda)['body'] ?? '', '1302 Live Oak St'));

    // Tina sees nothing yet.
    $this->actingAs($this->tina, 'sanctum')->getJson('/api/v1/coordinator/files')->assertOk()->assertJsonCount(0, 'data.files');
    $this->actingAs($this->tina, 'sanctum')->getJson("/api/v1/coordinator/files/{$id}")->assertNotFound();
    // James sees it waiting.
    $this->actingAs($this->james, 'sanctum')->getJson("/api/v1/deals/{$this->deal->uuid}/coordinators")->assertOk()
        ->assertJsonPath('data.approval', true)->assertJsonPath('data.shares.0.status', 'pending');

    // In Linda's queue, with what Tina would see.
    $item = collect($this->actingAs($this->linda, 'sanctum')->getJson('/api/v1/organisation/approvals')->assertOk()
        ->assertJsonPath('data.counts.coordinators', 1)->assertJsonPath('data.can.coordinators', true)->json('data.items'))->firstWhere('kind', 'coordinator');
    expect($item)->toMatchArray(['id' => $id, 'agent' => 'James Miller', 'summary' => 'Brooks Closings · 1302 Live Oak St'])
        ->and($item['detail']['switches'])->toBe(['dates' => true, 'documents' => true, 'parties' => true, 'messages' => false]);

    $this->actingAs($this->linda, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'approve'])->assertOk()->assertJsonPath('data.counts.coordinators', 0);

    Notification::assertSentTo($this->tina, DealShared::class);
    Notification::assertSentTo($this->james, CoordinatorShareDecided::class, fn ($n) => $n->inbox($this->james)['title'] === 'Your broker approved sharing 1302 Live Oak St');
    $this->actingAs($this->tina, 'sanctum')->getJson("/api/v1/coordinator/files/{$id}")->assertOk()->assertJsonPath('data.property', '1302 Live Oak St');
    expect(app(Tenancy::class)->asPlatform(fn () => AuditEvent::query()->where('subject_id', $id)->pluck('action')->all()))->toContain('coordinator.requested', 'coordinator.approved');
});

it('sends a share back with a note the agent sees, and the coordinator never gets it', function () {
    ($this->turnOn)();
    $id = ($this->shareAs)($this->james, $this->deal, $this->tina)->json('data.id');

    $this->actingAs($this->linda, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'return'])->assertUnprocessable()->assertJsonValidationErrors('text');
    $this->actingAs($this->linda, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'return', 'text' => 'Use our in-house coordinator for listings.'])->assertOk();

    expect(DealShare::query()->where('uuid', $id)->sole())->status->toBe('declined')->end_reason->toBe('declined')->decided_by->toBe($this->linda->id);
    Notification::assertNotSentTo($this->tina, DealShared::class);
    Notification::assertSentTo($this->james, CoordinatorShareDecided::class, fn ($n) => $n->inbox($this->james)['body'] === 'Use our in-house coordinator for listings.');
    $this->actingAs($this->james, 'sanctum')->getJson("/api/v1/deals/{$this->deal->uuid}/coordinators")
        ->assertJsonPath('data.shares.0.status', 'declined')->assertJsonPath('data.shares.0.note', 'Use our in-house coordinator for listings.');
    $this->actingAs($this->tina, 'sanctum')->getJson("/api/v1/coordinator/files/{$id}")->assertNotFound();
});

it('changes nothing for brokerages that leave it off', function () {
    ($this->shareAs)($this->james, $this->deal, $this->tina)->assertJsonPath('data.status', 'active');

    Notification::assertSentTo($this->tina, DealShared::class);
    Notification::assertNothingSentTo($this->linda);
    $this->actingAs($this->linda, 'sanctum')->getJson('/api/v1/organisation/approvals')->assertJsonPath('data.coordinator_approval', false)->assertJsonPath('data.counts.coordinators', 0);
});

it('lets only the designated broker turn it on, and only holders of the duty decide', function () {
    $this->actingAs($this->ana, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['coordinator_approval' => true])->assertForbidden();
    ($this->turnOn)();
    $id = ($this->shareAs)($this->james, $this->deal, $this->tina)->json('data.id');

    // Ana doesn't hold the duty yet: not in her queue, and she can't act on it.
    $this->actingAs($this->ana, 'sanctum')->getJson('/api/v1/organisation/approvals')->assertJsonPath('data.can.coordinators', false)->assertJsonPath('data.counts.coordinators', 0);
    $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'approve'])->assertNotFound();
    Notification::assertNotSentTo($this->ana, CoordinatorShareRequested::class);

    $this->actingAs($this->linda)->putJson("/organisation/staff/{$this->ana->id}", ['duties' => ['approve_coordinators']])->assertOk();
    $this->actingAs($this->ana, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'approve'])->assertOk();
    expect(DealShare::query()->where('uuid', $id)->value('status'))->toBe('active');
});

it('shows a team leader only their team’s requests, and passes overdue ones to the office admins who hold the duty', function () {
    ($this->turnOn)();
    $priyaDeal = approvalDeal($this->priya, $this->okoye, '9 Bay Ct');
    $tc = approvalCoordinator('Rae Lane', $this->priya);
    ($this->shareAs)($this->james, $this->deal, $this->tina);
    ($this->shareAs)($this->priya, $priyaDeal, $tc);

    $this->actingAs($this->linda, 'sanctum')->getJson('/api/v1/organisation/approvals')->assertJsonPath('data.counts.coordinators', 2);
    // A team leader decides once Linda gives them the duty, for their team only.
    $this->actingAs($this->linda)->putJson("/organisation/staff/{$this->ade->id}", ['duties' => ['approve_coordinators']])->assertOk();
    $ade = collect($this->actingAs($this->ade, 'sanctum')->getJson('/api/v1/organisation/approvals')->json('data.items'))->where('kind', 'coordinator');
    expect($ade->pluck('agent')->all())->toBe(['Priya Shah']);

    $this->actingAs($this->linda)->putJson("/organisation/staff/{$this->ana->id}", ['duties' => ['approve_coordinators']])->assertOk();
    $this->travelTo(CarbonImmutable::parse('2026-11-30 15:00:00', WorkingHours::TIMEZONE));
    $this->artisan('reos:approvals:fallback')->assertSuccessful();
    Notification::assertSentTo($this->ana, ApprovalOverdue::class, fn ($n) => $n->itemKind === 'coordinator');
});

it('ends a waiting share when the deal closes, and refuses to approve it after', function () {
    ($this->turnOn)();
    $id = ($this->shareAs)($this->james, $this->deal, $this->tina)->json('data.id');

    $this->deal->forceFill(['stage' => 'closed'])->save();
    app(DealShares::class)->dealChanged($this->deal);

    expect(DealShare::query()->where('uuid', $id)->sole())->status->toBe('ended')->end_reason->toBe('closed');
    $this->actingAs($this->linda, 'sanctum')->getJson('/api/v1/organisation/approvals')->assertJsonPath('data.counts.coordinators', 0);
});
