<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Brokerage\WorkingHours;
use App\Enums\OrganisationType;
use App\Models\AuditEvent;
use App\Models\Deal;
use App\Models\DealDate;
use App\Models\DealShare;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\CoordinatorFileLink;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/* Coordinators outside REOS, by email (A21.2, ADR 0106). */

/** The link in the last email to this address. */
function guestLink(string $email): string
{
    $link = null;
    Notification::assertSentOnDemand(CoordinatorFileLink::class, function (CoordinatorFileLink $n, array $channels, AnonymousNotifiable $to) use ($email, &$link): bool {
        if (($to->routes['mail'] ?? null) === $email) {
            $link = $n->link;
        }

        return true;
    });

    return (string) $link;
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-30 09:00:00', WorkingHours::TIMEZONE));
    $this->lone = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Lone Star Realty', 'states' => ['TX']]);
    $this->linda = User::factory()->withRole(Role::Broker, $this->lone)->withTwoFactor()->create(['name' => 'Linda Park']);
    $this->james = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'James Miller', 'email' => 'james@lonestar.example']);
    $this->deal = Deal::query()->create([
        'uuid' => (string) Str::uuid7(), 'user_id' => $this->james->id, 'organisation_id' => $this->lone->id, 'source' => 'reos', 'property' => '1302 Live Oak St', 'city' => 'Katy',
        'side' => 'buy', 'stage' => 'under_contract', 'price' => 425000,
        'parties' => [['name' => 'Rosa Lima', 'role' => 'buyer', 'email' => 'rosa@example.com', 'phone' => '(832) 555-0123']],
        'documents' => [['name' => 'Inspection report', 'status' => 'missing', 'url' => null]],
    ]);
    DealDate::query()->create(['deal_id' => $this->deal->id, 'kind' => 'option_period', 'label' => 'Option period ends', 'due_on' => '2026-12-04']);
    $this->shareByEmail = fn (array $body = []) => $this->actingAs($this->james, 'sanctum')->postJson("/api/v1/deals/{$this->deal->uuid}/coordinators/email", [
        'name' => 'Grace Hill', 'email' => 'Grace@HillClosings.example', 'switches' => ['parties' => false], ...$body,
    ]);
});

it('opens the file once from the link, then loses it when the deal closes (the done-when)', function () {
    $id = ($this->shareByEmail)()->assertCreated()->assertJsonPath('data.status', 'active')->assertJsonPath('data.switches.messages', false)->json('data.id');
    $link = guestLink('grace@hillclosings.example');
    expect($link)->toContain("/shared-files/{$id}/open/");

    // Without the link: nothing.
    $this->get("/shared-files/{$id}")->assertOk()->assertSee('Open your shared file')->assertDontSee('1302 Live Oak St');

    // The link starts a session for this file, then it's spent.
    $this->get($link)->assertRedirect("/shared-files/{$id}");
    $this->get("/shared-files/{$id}")->assertOk()->assertSee('1302 Live Oak St')->assertSee('Option period ends')->assertSee('Inspection report')
        ->assertDontSee('Rosa Lima')->assertDontSee('(832) 555-0123');
    expect(DealShare::query()->where('uuid', $id)->sole())->guest_token_hash->toBeNull()->guest_opened_at->not->toBeNull();

    // A forwarded copy, in another browser, no longer works.
    $this->flushSession();
    $this->get($link)->assertRedirect("/shared-files/{$id}");
    $this->get("/shared-files/{$id}")->assertSee('Open your shared file')->assertDontSee('1302 Live Oak St');

    // The deal closes: access ends, even with a fresh link.
    $this->post("/shared-files/{$id}/link", ['email' => 'grace@hillclosings.example'])->assertRedirect();
    $fresh = guestLink('grace@hillclosings.example');
    $this->deal->forceFill(['stage' => 'closed'])->save();
    $this->get($fresh)->assertRedirect();
    $this->get("/shared-files/{$id}")->assertDontSee('1302 Live Oak St');
    expect(DealShare::query()->where('uuid', $id)->sole())->status->toBe('ended')->end_reason->toBe('closed');
    expect(app(Tenancy::class)->asPlatform(fn () => AuditEvent::query()->where('subject_id', $id)->pluck('action')->all()))->toContain('coordinator.shared', 'coordinator.guest_opened');
});

it('sends a new link only to the address the agent gave, and says the same either way', function () {
    $id = ($this->shareByEmail)()->json('data.id');
    Notification::fake();

    $this->post("/shared-files/{$id}/link", ['email' => 'someone@else.example'])->assertRedirect("/shared-files/{$id}");
    Notification::assertNothingSent();
    $this->get("/shared-files/{$id}")->assertSee('If that address can open this file');

    $this->post("/shared-files/{$id}/link", ['email' => 'GRACE@hillclosings.example'])->assertRedirect();
    Notification::assertSentOnDemandTimes(CoordinatorFileLink::class, 1);
});

it('waits for the broker where the brokerage approves shares first, and emails only once approved', function () {
    $this->actingAs($this->linda, 'sanctum')->putJson('/api/v1/organisation/approvals/settings', ['coordinator_approval' => true])->assertOk();
    $id = ($this->shareByEmail)()->assertJsonPath('data.status', 'pending')->json('data.id');
    Notification::assertSentOnDemandTimes(CoordinatorFileLink::class, 0);

    $item = collect($this->actingAs($this->linda, 'sanctum')->getJson('/api/v1/organisation/approvals')->json('data.items'))->firstWhere('kind', 'coordinator');
    expect($item['summary'])->toBe('grace@hillclosings.example · 1302 Live Oak St')->and($item['detail']['guest'])->toBeTrue();

    $this->actingAs($this->linda, 'sanctum')->postJson("/api/v1/organisation/approvals/coordinator/{$id}", ['action' => 'approve'])->assertOk();
    expect(guestLink('grace@hillclosings.example'))->toContain($id);
});

it('shows on the deal as by email, with the parts on, and can be removed', function () {
    $id = ($this->shareByEmail)(['switches' => ['parties' => true, 'messages' => true]])->json('data.id');

    $this->actingAs($this->james, 'sanctum')->getJson("/api/v1/deals/{$this->deal->uuid}/coordinators")->assertOk()
        ->assertJsonPath('data.shares.0.guest', true)->assertJsonPath('data.shares.0.email', 'grace@hillclosings.example')
        ->assertJsonPath('data.shares.0.coordinator', 'Grace Hill')->assertJsonPath('data.shares.0.switches.messages', false);

    $link = guestLink('grace@hillclosings.example');
    $this->actingAs($this->james, 'sanctum')->deleteJson("/api/v1/deal-shares/{$id}")->assertOk();
    auth()->forgetGuards();
    $this->get($link)->assertRedirect();
    $this->get("/shared-files/{$id}")->assertDontSee('1302 Live Oak St');
});

it('refuses a closed deal, a coordinator already on RealPod, and review accounts (A20.1)', function () {
    $this->deal->forceFill(['stage' => 'closed'])->save();
    ($this->shareByEmail)()->assertUnprocessable()->assertJsonValidationErrors('deal');
    $this->deal->forceFill(['stage' => 'under_contract'])->save();

    ($this->shareByEmail)(['email' => 'not-an-email'])->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->james->forceFill(['sandbox' => true])->save();
    ($this->shareByEmail)()->assertUnprocessable()->assertJsonValidationErrors('email');
    Notification::assertSentOnDemandTimes(CoordinatorFileLink::class, 0);
});

it('expires an unused link after 14 days', function () {
    $id = ($this->shareByEmail)()->json('data.id');
    $link = guestLink('grace@hillclosings.example');

    $this->travel(15)->days();
    $this->get($link)->assertRedirect();
    $this->get("/shared-files/{$id}")->assertSee('Open your shared file')->assertDontSee('1302 Live Oak St');
});
