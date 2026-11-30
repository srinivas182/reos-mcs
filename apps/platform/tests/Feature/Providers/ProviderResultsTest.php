<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Messaging\Conversations;
use App\Models\Deal;
use App\Models\DealShare;
use App\Models\Message;
use App\Models\ProviderCategory;
use App\Models\ProviderProfile;
use App\Models\ProviderRequest;
use App\Models\ProviderReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* Provider results (B21.4, ADR 0108): requests, connections and replies over time, never referral fees. */

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-11-30 10:00', 'America/Chicago'));
    $this->tina = User::factory()->withRole(Role::Provider)->create(['name' => 'Tina Brooks']);
    $this->profile = ProviderProfile::query()->create([
        'user_id' => $this->tina->id, 'provider_category_id' => ProviderCategory::query()->where('key', 'transaction-coordinator')->value('id'),
        'status' => ProviderProfile::LIVE, 'live_at' => now(), 'tier' => 'pro', 'business_name' => 'Brooks Closings', 'welcomed_at' => now(),
    ]);
    $this->request = function (string $by, string $status, string $at, ?User $agent = null): ProviderRequest {
        $agent ??= User::factory()->withRole(Role::Agent)->create();
        $request = ProviderRequest::query()->create([
            'uuid' => (string) Str::uuid7(), 'provider_profile_id' => $this->profile->id, 'provider_id' => $this->tina->id, 'agent_id' => $agent->id,
            'provider_category_id' => $this->profile->provider_category_id, 'status' => $status, 'initiated_by' => $by,
            'expires_at' => CarbonImmutable::parse($at)->addDays(14), 'responded_at' => $status === 'pending' ? null : $at,
        ]);
        $request->forceFill(['created_at' => $at])->save();

        return $request;
    };
});

it('matches the provider’s requests, connections, replies and rating (the done-when)', function () {
    $james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
    ($this->request)('provider', 'accepted', '2026-11-03 09:00', $james);
    ($this->request)('provider', 'accepted', '2026-10-12 09:00');
    ($this->request)('provider', 'declined', '2026-10-14 09:00');
    ($this->request)('provider', 'pending', '2026-09-01 09:00');     // expired by now: no answer
    ($this->request)('provider', 'pending', '2026-11-28 09:00');     // still waiting
    ($this->request)('agent', 'accepted', '2026-11-10 09:00');       // an agent connected from the directory
    ($this->request)('provider', 'accepted', '2026-04-01 09:00');    // older than six months
    DealShare::query()->create(['uuid' => (string) Str::uuid7(), 'deal_id' => Deal::query()->create([
        'uuid' => (string) Str::uuid7(), 'user_id' => $james->id, 'source' => 'reos', 'property' => '1302 Live Oak St', 'side' => 'buy', 'stage' => 'under_contract', 'parties' => [], 'documents' => [],
    ])->id, 'agent_id' => $james->id, 'coordinator_id' => $this->tina->id, 'switches' => DealShare::DEFAULTS, 'status' => 'active']);
    ProviderReview::query()->create(['uuid' => (string) Str::uuid7(), 'provider_profile_id' => $this->profile->id, 'agent_id' => $james->id, 'provider_request_id' => ProviderRequest::query()->value('id'), 'rating' => 5]);

    // James wrote first; Tina answered 40 minutes later.
    $conversation = app(Conversations::class)->start($james, [$this->tina->id], 'Can you take my Live Oak file?');
    Message::query()->create(['uuid' => (string) Str::uuid7(), 'conversation_id' => $conversation->id, 'user_id' => $this->tina->id, 'body' => 'Yes, send it over.'])
        ->forceFill(['created_at' => now()->addMinutes(40)])->save();

    $data = $this->actingAs($this->tina, 'sanctum')->getJson('/api/v1/provider/results')->assertOk()->json('data');

    expect($data['since'])->toBe('2026-06-01')
        ->and($data['totals'])->toBe(['sent' => 5, 'accepted' => 2, 'declined' => 1, 'no_answer' => 1, 'waiting' => 1, 'connected' => 1, 'connections' => 4, 'files' => 1])
        ->and($data['rate'])->toBe(50)
        ->and($data['reply_minutes'])->toBe(40)
        ->and($data['rating'])->toBe(['average' => 5, 'count' => 1])
        ->and(collect($data['months'])->firstWhere('month', '2026-11'))->toBe(['month' => '2026-11', 'sent' => 2, 'accepted' => 1, 'connected' => 1])
        ->and(collect($data['months'])->pluck('month')->all())->toBe(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11']);
});

it('shows results on the provider’s Results page, with their community’s beneath', function () {
    ($this->request)('provider', 'accepted', '2026-11-03 09:00');

    $this->actingAs($this->tina)->get('/provider/results')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('provider/results')->where('results.totals.sent', 1)->where('community.members', 0));
});

it('is the provider’s own: people without a profile get nothing, and other providers see only theirs', function () {
    $agent = User::factory()->withRole(Role::Agent)->create();
    $this->actingAs($agent, 'sanctum')->getJson('/api/v1/provider/results')->assertNotFound();

    ($this->request)('provider', 'accepted', '2026-11-03 09:00');
    $other = User::factory()->withRole(Role::Provider)->create();
    ProviderProfile::query()->create(['user_id' => $other->id, 'provider_category_id' => $this->profile->provider_category_id, 'status' => ProviderProfile::LIVE, 'live_at' => now(), 'tier' => 'pro', 'business_name' => 'Rae Lane', 'welcomed_at' => now()]);
    $this->actingAs($other, 'sanctum')->getJson('/api/v1/provider/results')->assertOk()->assertJsonPath('data.totals.sent', 0)->assertJsonPath('data.rate', null);
});
