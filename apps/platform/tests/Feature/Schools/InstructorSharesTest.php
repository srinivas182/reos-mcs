<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Billing\OrderStatus;
use App\Billing\Payouts\RevenueSplit;
use App\Enums\OrganisationType;
use App\Features\Flags;
use App\Models\AuditEvent;
use App\Models\ConnectedAccount;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\PayoutLine;
use App\Models\Price;
use App\Models\Product;
use App\Models\ProductSplit;
use App\Models\User;
use Database\Seeders\Demo\DemoBilling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * A share per instructor (C21.7, ADR 0111): the school's default, or a
 * share agreed with one instructor, used by their sessions and payouts.
 */

beforeEach(function () {
    $this->travelTo('2026-11-24 15:00:00');
    app(DemoBilling::class)->seed();
    $flags = app(Flags::class);
    $flag = $flags->flag('video_rooms');
    $flag->forceFill(['stage' => 'everyone'])->save();
    $flags->changed($flag);
    $this->school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->paul = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $this->school)->create(['name' => 'Paul Diaz']);
    $this->rachel = User::factory()->withRole(Role::Instructor, $this->school)->create(['name' => 'Dr. Rachel Hughes']);
    $this->omar = User::factory()->withRole(Role::Instructor, $this->school)->create(['name' => 'Omar Reyes']);
    $this->actingAs($this->paul, 'sanctum')->putJson('/api/v1/school/settings', ['trec_provider_number' => '0518', 'ce_authority' => false, 'instructor_share' => 70])->assertOk();
    foreach ([$this->rachel, $this->omar] as $instructor) {
        $this->actingAs($instructor)->putJson('/api/v1/bookings/offer', [
            'bio' => 'Contracts and finance.', 'languages' => ['en'], 'topics' => [], 'hours' => ['mon' => [['13:00', '17:00']]],
            'timezone' => 'America/Chicago', 'price_30_cents' => 5000, 'price_60_cents' => 9000, 'active' => true,
        ])->assertOk();
    }
});

/** A paid 60-minute session with the instructor, recorded for payouts. */
function soldSession(User $instructor): Order
{
    $product = Product::query()->where('key', "session-{$instructor->id}-60")->sole();
    $price = Price::query()->where('product_id', $product->id)->where('state_code', 'TX')->sole();
    $order = Order::query()->forceCreate([
        'uuid' => (string) Str::uuid7(), 'user_id' => User::factory()->create()->id, 'product_id' => $product->id, 'price_id' => $price->id, 'state_code' => 'TX',
        'amount_cents' => 9000, 'discount_cents' => 0, 'currency' => 'usd', 'gateway' => 'simulator', 'environment' => 'simulator', 'status' => OrderStatus::Paid, 'paid_at' => now(), 'total_cents' => 9000, 'tax_cents' => 0,
    ]);
    app(RevenueSplit::class)->record($order);

    return $order;
}

it("pays an instructor their own share, and everyone else the school's (the done-when)", function () {
    $this->actingAs($this->paul, 'sanctum')->getJson('/api/v1/school/instructors')->assertOk()
        ->assertJsonPath('data', [
            ['user_id' => $this->rachel->id, 'name' => 'Dr. Rachel Hughes', 'share' => null, 'effective' => 70],
            ['user_id' => $this->omar->id, 'name' => 'Omar Reyes', 'share' => null, 'effective' => 70],
        ]);

    $this->putJson("/api/v1/school/instructors/{$this->rachel->id}/share", ['percent' => 85])->assertOk()->assertJsonPath('data.0.share', 85)->assertJsonPath('data.0.effective', 85);
    expect(AuditEvent::query()->where('action', 'school.instructor_share_changed')->sole()->properties)->toMatchArray(['before' => 70, 'after' => 85, 'own' => true])
        ->and(ProductSplit::query()->where('payee_user_id', $this->rachel->id)->pluck('percent')->unique()->all())->toBe([85]);

    // $90 a session: REOS's 10% fee, then 85% of the rest for Rachel and 70% for Omar.
    soldSession($this->rachel);
    soldSession($this->omar);
    expect(PayoutLine::query()->where('payee_type', ConnectedAccount::USER)->where('payee_id', $this->rachel->id)->value('amount_cents'))->toBe(intdiv(8100 * 85, 100))
        ->and(PayoutLine::query()->where('payee_type', ConnectedAccount::USER)->where('payee_id', $this->omar->id)->value('amount_cents'))->toBe(intdiv(8100 * 70, 100));

    // Their earnings say what they get.
    $this->actingAs($this->rachel, 'sanctum')->getJson('/api/v1/me/earnings')->assertOk()->assertJsonPath('shares', [['school' => 'Texas Realty School', 'percent' => 85, 'own' => true]]);
    $this->actingAs($this->omar, 'sanctum')->getJson('/api/v1/me/earnings')->assertJsonPath('shares.0.own', false)->assertJsonPath('shares.0.percent', 70);

    // Saving the school's settings keeps Rachel's share; putting her back on the default does.
    $this->actingAs($this->paul, 'sanctum')->putJson('/api/v1/school/settings', ['trec_provider_number' => '0518', 'ce_authority' => false, 'instructor_share' => 75])->assertOk();
    $this->getJson('/api/v1/school/instructors')->assertJsonPath('data.0.effective', 85)->assertJsonPath('data.1.effective', 75);
    $this->putJson("/api/v1/school/instructors/{$this->rachel->id}/share", ['percent' => null])->assertOk()->assertJsonPath('data.0.share', null)->assertJsonPath('data.0.effective', 75);
    expect(ProductSplit::query()->where('payee_user_id', $this->rachel->id)->pluck('percent')->unique()->all())->toBe([75]);

    $this->actingAs($this->paul)->get('/school/settings')->assertOk()->assertInertia(fn (Assert $page) => $page->component('school/settings')->has('instructors', 2));
});

it('keeps shares between 50 and 100 and to the school’s own instructors', function () {
    $this->actingAs($this->paul, 'sanctum')->putJson("/api/v1/school/instructors/{$this->rachel->id}/share", ['percent' => 40])->assertUnprocessable()->assertJsonValidationErrors('percent');
    $this->putJson("/api/v1/school/instructors/{$this->rachel->id}/share", [])->assertUnprocessable()->assertJsonValidationErrors('percent');

    $elsewhere = User::factory()->withRole(Role::Instructor, Organisation::factory()->ofType(OrganisationType::School)->create())->create();
    $this->putJson("/api/v1/school/instructors/{$elsewhere->id}/share", ['percent' => 90])->assertNotFound();
    $this->actingAs($this->rachel, 'sanctum')->putJson("/api/v1/school/instructors/{$this->rachel->id}/share", ['percent' => 100])->assertNotFound();
});
