<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Brokerage\BrokerBriefs;
use App\Brokerage\WorkingHours;
use App\Enums\OrganisationType;
use App\Models\AuditEvent;
use App\Models\Organisation;
use App\Models\SocialPost;
use App\Models\User;
use App\Notifications\BrokerBriefReady;
use App\Teams\LeadRouting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/* Time zones beyond Texas Central (A21.3, ADR 0107): an El Paso brokerage works on Mountain time. */

beforeEach(function () {
    Notification::fake();
    $this->sun = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Sun City Realty', 'states' => ['TX']]);
    $this->team = Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Franklin Team', 'parent_id' => $this->sun->id]);
    $this->rosa = User::factory()->withRole(Role::Broker, $this->sun)->withTwoFactor()->create(['name' => 'Rosa Ortiz']);
    $this->leo = User::factory()->withRole(Role::Agent, $this->sun)->create(['name' => 'Leo Vargas']);
});

it('counts working hours, lead routing’s off hours and the morning brief in the brokerage’s own zone (the done-when)', function () {
    // Monday, 8:00 Central is 7:00 in El Paso.
    $this->travelTo(CarbonImmutable::parse('2026-11-30 08:00', 'America/Chicago'));
    $this->actingAs($this->rosa, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['timezone' => 'America/Denver'])->assertOk()->assertJsonPath('data.timezone', 'America/Denver');
    SocialPost::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $this->leo->id, 'body' => 'Open house Saturday.', 'media' => [], 'attribution' => 'Leo Vargas · Sun City Realty', 'status' => 'approval', 'approval_requested_at' => now()]);

    // Not yet 7:30 in El Paso: no brief, although it's past 7:30 Central.
    expect(app(BrokerBriefs::class)->sendDue())->toBe(0);
    Notification::assertNothingSentTo($this->rosa);

    // 7:30 Mountain (8:30 Central): the brief, once.
    $this->travelTo(CarbonImmutable::parse('2026-11-30 07:30', 'America/Denver'));
    expect(app(BrokerBriefs::class)->sendDue())->toBe(1);
    expect(app(BrokerBriefs::class)->sendDue())->toBe(0);
    Notification::assertSentToTimes($this->rosa, BrokerBriefReady::class, 1);

    // The post waited from 8:00 Central (7:00 Mountain, before work) to 9:00 Mountain: 1 working hour there, not 2.
    $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00', 'America/Denver'));
    expect($this->actingAs($this->rosa, 'sanctum')->getJson('/api/v1/organisation/approvals')->json('data.items.0.hours'))->toEqual(1.0);

    // A team's off hours (8 PM to 8 AM) follow its brokerage: 7:30 Mountain is still off hours.
    expect(LeadRouting::offHours(LeadRouting::rules($this->team), CarbonImmutable::parse('2026-11-30 07:30', 'America/Denver'), WorkingHours::zoneOf($this->team)))->toBeTrue()
        ->and(LeadRouting::offHours(LeadRouting::rules($this->team), CarbonImmutable::parse('2026-11-30 07:30', 'America/Denver')))->toBeFalse();
    expect(AuditEvent::query()->where('action', 'approvals.settings')->latest('id')->value('properties'))->toMatchArray(['after' => ['timezone' => 'America/Denver']]);
});

it('keeps Central for brokerages that haven’t chosen, and only offers US zones', function () {
    expect(WorkingHours::zoneOf($this->sun))->toBe('America/Chicago')->and(WorkingHours::zoneOf(null))->toBe('America/Chicago');

    $this->actingAs($this->rosa, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['timezone' => 'Europe/Madrid'])->assertUnprocessable()->assertJsonValidationErrors('timezone');
    $this->actingAs($this->leo, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['timezone' => 'America/Denver'])->assertNotFound();
});

it('sends the brief on the brokerage’s own weekdays', function () {
    $this->sun->forceFill(['timezone' => 'Pacific/Honolulu'])->save();
    SocialPost::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $this->leo->id, 'body' => 'Open house Saturday.', 'media' => [], 'attribution' => 'Leo Vargas · Sun City Realty', 'status' => 'approval', 'approval_requested_at' => now()]);

    // Monday 2:00 AM Central is still Sunday evening in Honolulu.
    expect(app(BrokerBriefs::class)->sendDue(CarbonImmutable::parse('2026-11-30 02:00', 'America/Chicago')))->toBe(0);
    expect(app(BrokerBriefs::class)->sendDue(CarbonImmutable::parse('2026-11-30 07:31', 'Pacific/Honolulu')))->toBe(1);
});
