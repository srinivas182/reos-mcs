<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Billing\OrderStatus;
use App\Enums\OrganisationType;
use App\Models\AssociationEvent;
use App\Models\AssociationEventRegistration;
use App\Models\AssociationMember;
use App\Models\AuditEvent;
use App\Models\CeCompletion;
use App\Models\ConnectedAccount;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\PayoutLine;
use App\Models\Price;
use App\Models\User;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\DemoBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * Paid association events (C21.7, ADR 0111): a member price and a public
 * price through REOS billing, CE on attendance, and refunds.
 */

function paidMember(Organisation $tr, string $name): User
{
    $user = User::factory()->withRole(Role::Agent)->create(['name' => $name, 'email_verified_at' => now(), 'current_state' => 'TX']);
    [$first, $last] = explode(' ', $name, 2);
    app(Tenancy::class)->asPlatform(fn () => AssociationMember::query()->create([
        'organisation_id' => $tr->id, 'nrds_id' => (string) random_int(100000000, 199999999), 'first_name' => $first, 'last_name' => $last, 'email' => $user->email,
        'member_type' => 'realtor', 'status' => 'active', 'user_id' => $user->id, 'linked_at' => now(), 'synced_at' => now(),
    ]));

    return $user;
}

/** Pays the held seat on the simulator, as the person. */
function payFor(object $test, User $user, string $checkoutUrl): Order
{
    $price = basename((string) parse_url($checkoutUrl, PHP_URL_PATH));
    $started = $test->actingAs($user)->postJson("/checkout/{$price}", ['postal_code' => '78701']);
    $started->assertCreated();
    $order = Order::query()->where('uuid', $started->json('order'))->sole();
    $test->post("/checkout/orders/{$order->uuid}/simulate");
    $test->get("/checkout/orders/{$order->uuid}/return")->assertOk();

    return $order->refresh();
}

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-23 10:00', 'America/Chicago'));
    app(DemoBilling::class)->seed();
    $this->tr = Organisation::factory()->ofType(OrganisationType::Association)->create(['name' => 'Texas REALTORS®', 'slug' => 'texas-realtors']);
    $this->karen = User::factory()->withRole(Role::AssociationAdmin, $this->tr)->withTwoFactor()->create(['name' => 'Karen Webb']);
    $this->ava = paidMember($this->tr, 'Ava Nguyen');
    // Leo is an agent on REOS, but not a member.
    $this->leo = User::factory()->withRole(Role::Agent)->create(['name' => 'Leo Grant', 'email_verified_at' => now(), 'current_state' => 'TX']);
    $this->event = fn (array $extra = []) => $this->actingAs($this->karen, 'sanctum')->postJson('/api/v1/association/events', [
        'title' => 'Legal Update I at Winter Conference', 'format' => 'in_person', 'place' => 'Austin Convention Center', 'starts_at' => '2026-12-03T15:00:00Z', 'minutes' => 240,
        'ce_course_number' => 'TREC 40123', 'ce_hours' => 4, 'ce_course_code' => 'legal_update_1', 'member_price_cents' => 4500, 'public_price_cents' => 9500, ...$extra,
    ]);
});

it('charges a non-member the public price and a member the member price, with CE on attendance (the done-when)', function () {
    $id = ($this->event)()->assertCreated()->json('data.id');
    expect(AuditEvent::query()->where('action', 'association.event_scheduled')->sole()->properties)->toMatchArray(['member_price_cents' => 4500, 'public_price_cents' => 9500]);

    // Ava, a member: $45.
    $this->actingAs($this->ava, 'sanctum')->getJson('/api/v1/me/associations')->assertJsonPath('data.0.events.0.price', ['member' => 4500, 'public' => 9500])->assertJsonPath('data.0.events.0.my_price', 4500);
    $held = $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk()->assertJsonPath('status', 'held')->assertJsonPath('going', false);
    $avaOrder = payFor($this, $this->ava, (string) $held->json('checkout_url'));

    // Leo, not a member: the event's page, then $95.
    $this->actingAs($this->leo)->get("/association-events/{$id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('association/event')->where('member', false)->where('event.my_price', 9500)->where('association', 'Texas REALTORS®'));
    $leoHeld = $this->actingAs($this->leo, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk()->assertJsonPath('status', 'held');
    $leoOrder = payFor($this, $this->leo, (string) $leoHeld->json('checkout_url'));

    expect($avaOrder->status)->toBe(OrderStatus::Paid)->and($avaOrder->amount_cents)->toBe(4500)
        ->and($leoOrder->status)->toBe(OrderStatus::Paid)->and($leoOrder->amount_cents)->toBe(9500);
    $registrations = AssociationEventRegistration::query()->where('association_event_id', AssociationEvent::query()->where('uuid', $id)->value('id'))->get()->keyBy('user_id');
    expect($registrations[$this->ava->id])->status->toBe('going')->price->toBe('member')->order_id->toBe($avaOrder->id)
        ->and($registrations[$this->leo->id])->status->toBe('going')->price->toBe('public');

    // The association is paid each sale, less REOS's fee.
    expect(PayoutLine::query()->where('payee_type', ConnectedAccount::ORGANISATION)->where('payee_id', $this->tr->id)->sum('gross_cents'))->toBe(4500 + 9500);

    // CE on attendance, as for free events.
    $this->travelTo(CarbonImmutable::parse('2026-12-03 14:00', 'America/Chicago'));
    $this->actingAs($this->karen, 'sanctum')->putJson("/api/v1/association/events/{$id}/attendance", ['user_ids' => [$this->ava->id, $this->leo->id]])->assertOk()->assertJsonPath('data.ce_issued', 2);
    expect(CeCompletion::query()->where('source', 'association_event')->count())->toBe(2);
});

it('keeps the member price for members, and members-only events for members', function () {
    $id = ($this->event)()->json('data.id');
    $event = AssociationEvent::query()->where('uuid', $id)->sole();
    $memberPrice = $event->member_product_id;

    // Leo can't buy at the member price, even with its link.
    $price = Price::query()->where('product_id', $memberPrice)->where('state_code', 'TX')->sole();
    $this->actingAs($this->leo)->postJson("/checkout/{$price->id}", ['postal_code' => '78701'])->assertUnprocessable()->assertJsonValidationErrors(['price' => 'This price is for members of the association.']);

    // Members only: Leo can't see or register for it.
    $members = ($this->event)(['title' => 'Members breakfast', 'public_price_cents' => null, 'member_price_cents' => null])->json('data.id');
    $this->actingAs($this->leo)->get("/association-events/{$members}")->assertNotFound();
    $this->actingAs($this->leo, 'sanctum')->postJson("/api/v1/me/associations/events/{$members}/registration")->assertNotFound();
    $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/events/{$members}/registration")->assertOk()->assertJsonPath('status', 'going');

    // Signed out, the page shows the public price and asks to sign in.
    $this->app['auth']->forgetGuards();
    $this->get("/association-events/{$id}")->assertOk()->assertInertia(fn (Assert $page) => $page->component('public/association-event')->where('event.price.public', 9500)->where('event.my_price', null));

    // A member price above the public price is refused.
    ($this->event)(['member_price_cents' => 12000])->assertUnprocessable()->assertJsonValidationErrors('member_price_cents');
});

it('holds the last seat while someone pays, refunds in time, and refunds everyone when the event is cancelled', function () {
    $id = ($this->event)(['capacity' => 1])->json('data.id');
    $held = $this->actingAs($this->leo, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk()->json('checkout_url');
    // Held: nobody else can take it meanwhile.
    $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertUnprocessable()->assertJsonValidationErrors(['event' => 'This is full.']);
    $order = payFor($this, $this->leo, (string) $held);

    // Cancelling more than 24 hours before refunds in full.
    $this->actingAs($this->leo, 'sanctum')->deleteJson("/api/v1/me/associations/events/{$id}/registration")->assertOk();
    expect($order->refresh()->status)->toBe(OrderStatus::Refunded);

    // Within 24 hours, a paid seat isn't refunded.
    $again = $this->actingAs($this->ava, 'sanctum')->postJson("/api/v1/me/associations/events/{$id}/registration")->assertOk()->json('checkout_url');
    $avaOrder = payFor($this, $this->ava, (string) $again);
    $this->travelTo(CarbonImmutable::parse('2026-12-03 06:00', 'America/Chicago'));
    $this->actingAs($this->ava, 'sanctum')->deleteJson("/api/v1/me/associations/events/{$id}/registration")->assertUnprocessable()->assertJsonValidationErrors('event');

    // The association cancels: everyone who paid is refunded.
    $this->actingAs($this->karen, 'sanctum')->deleteJson("/api/v1/association/events/{$id}")->assertOk();
    expect($avaOrder->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and(AuditEvent::query()->where('action', 'association.event_cancelled')->sole()->properties)->toMatchArray(['refunded' => 1]);
});
