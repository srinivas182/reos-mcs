<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Billing\Ledger\Ledger;
use App\Billing\Ledger\Points;
use App\Enums\OrganisationType;
use App\Models\AgentProfile;
use App\Models\AuditEvent;
use App\Models\Contact;
use App\Models\ContactNote;
use App\Models\Organisation;
use App\Models\PointsCampaign;
use App\Models\PointsStatement;
use App\Models\SessionBooking;
use App\Models\User;
use App\Rewards\PointsStatements;
use App\Services\Authorization\Memberships;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Friday 27 November 2026, 10:00 in Chicago.
    $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00', 'America/Chicago'));
    $this->lone = Organisation::factory()->create(['name' => 'Lone Star Realty', 'states' => ['TX']]);
    $this->hill = Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Hill Country Team', 'parent_id' => $this->lone->id]);
    $this->linda = User::factory()->withRole(Role::Broker, $this->lone)->withTwoFactor()->create(['name' => 'Linda Park']);
    $this->omar = User::factory()->withRole(Role::Broker, $this->hill)->withTwoFactor()->create(['name' => 'Omar Okoye']);
    // James is on the Hill Country team; Priya is at the brokerage, on no team.
    $this->james = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'James Miller', 'current_state' => 'TX']);
    app(Memberships::class)->attach($this->james, Role::Agent, $this->hill);
    $this->priya = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'Priya Shah', 'current_state' => 'TX']);
    foreach ([$this->james, $this->priya] as $agent) {
        AgentProfile::query()->create(['user_id' => $agent->id, 'goal' => 'launch']);
    }
});

/** Five conversations today: the launch conversations goal (20 points). */
function talkedToFive(User $agent): void
{
    $contact = Contact::query()->create(['uuid' => (string) Str::uuid(), 'owner_type' => 'user', 'owner_id' => $agent->id, 'first_name' => 'Ana', 'last_name' => 'Client']);
    foreach (range(1, 5) as $i) {
        (new ContactNote)->forceFill(['contact_id' => $contact->id, 'author_id' => $agent->id, 'body' => "Call {$i}", 'source' => 'reos', 'created_at' => now(), 'updated_at' => now()])->save();
    }
}

function campaign(array $values = []): array
{
    return [...['title' => 'Follow-up week', 'goal' => 'conversations', 'multiplier' => 2, 'starts_on' => '2026-11-27', 'ends_on' => '2026-11-30', 'budget' => 1000], ...$values];
}

describe('team bonus campaigns (B21.5)', function () {
    it('counts a team campaign only for its team (the done-when)', function () {
        // Omar leads the Hill Country team: without Run bonus campaigns he sees the team's campaigns but can't start one.
        $this->actingAs($this->omar)->get('/organisation/rewards')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('organisation/rewards')->where('team', 'Hill Country Team')->where('can_run', false)->where('modes', null)->where('statements', null)->where('teams', []));
        $this->postJson('/api/v1/organisation/rewards/campaigns', campaign())->assertForbidden();

        $this->actingAs($this->linda)->putJson("/organisation/staff/{$this->omar->id}", ['duties' => ['run_campaigns']])->assertOk();
        $id = $this->actingAs($this->omar)->postJson('/api/v1/organisation/rewards/campaigns', campaign(['title' => 'Hill Country follow-ups', 'team' => 9999]))->assertCreated()->json('data.id');
        // A team leader's campaign is always for their own team, whatever they send.
        expect(PointsCampaign::query()->where('uuid', $id)->sole()->team_id)->toBe($this->hill->id)
            ->and(AuditEvent::query()->where('action', 'points_campaign.created')->sole()->properties)->toMatchArray(['team' => 'Hill Country Team']);

        talkedToFive($this->james);
        talkedToFive($this->priya);
        $this->actingAs($this->james)->getJson('/api/v1/goals/today')->assertOk()->assertJsonPath('data.bonus_today', 20)->assertJsonPath('data.campaigns.0.title', 'Hill Country follow-ups');
        $this->actingAs($this->priya)->getJson('/api/v1/goals/today')->assertOk()->assertJsonPath('data.bonus_today', 0)->assertJsonPath('data.campaigns', []);
        expect(app(Points::class)->balance($this->james))->toBe(40)->and(app(Points::class)->balance($this->priya))->toBe(20);

        // The brokerage funds it.
        $ledger = app(Ledger::class);
        expect($ledger->balance($ledger->organisation($this->lone, 'points')))->toBe(-20);

        // Omar sees only his team's campaigns; Linda sees all of them, with the team.
        $this->actingAs($this->linda)->postJson('/api/v1/organisation/rewards/campaigns', campaign(['title' => 'Everyone: CE']))->assertCreated();
        $this->actingAs($this->omar)->getJson('/api/v1/organisation/rewards')->assertOk()->assertJsonCount(1, 'data.campaigns')->assertJsonPath('data.campaigns.0.team', 'Hill Country Team')->assertJsonPath('data.statements', null);
        $this->actingAs($this->linda)->getJson('/api/v1/organisation/rewards')->assertOk()->assertJsonCount(2, 'data.campaigns')
            ->assertJsonPath('data.teams', [['id' => $this->hill->id, 'name' => 'Hill Country Team']]);
    });

    it('lets a broker aim a campaign at one team, and refuses a team that is not theirs', function () {
        $other = Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Bayou Group', 'parent_id' => Organisation::factory()->create()->id]);
        $this->actingAs($this->linda)->postJson('/api/v1/organisation/rewards/campaigns', campaign(['team' => $other->id]))->assertUnprocessable()->assertJsonValidationErrors('team');
        $this->post('/organisation/rewards/campaigns', campaign(['team' => $this->hill->id]))->assertSessionHasNoErrors();
        expect(PointsCampaign::query()->sole()->team_id)->toBe($this->hill->id);

        // A team leader can end only their team's campaigns.
        $this->actingAs($this->linda)->putJson("/organisation/staff/{$this->omar->id}", ['duties' => ['run_campaigns']])->assertOk();
        $everyone = $this->actingAs($this->linda)->postJson('/api/v1/organisation/rewards/campaigns', campaign(['title' => 'Everyone']))->json('data.id');
        $this->actingAs($this->omar)->postJson("/api/v1/organisation/rewards/campaigns/{$everyone}/end")->assertNotFound();
        $this->postJson('/api/v1/organisation/rewards/campaigns/'.PointsCampaign::query()->where('team_id', $this->hill->id)->value('uuid').'/end')->assertOk();

        // Ended early, it keeps what was planned (S23.4, B060).
        $ended = PointsCampaign::query()->where('team_id', $this->hill->id)->sole();
        expect($ended->planned_budget)->toBeGreaterThan(0)->and($ended->planned_ends_on)->not->toBeNull();
    });
});

describe('the points statement (B21.5)', function () {
    it("shows the points its campaigns gave and its agents redeemed with its mentors on the brokerage's statement (the done-when)", function () {
        $this->actingAs($this->linda)->post('/organisation/rewards/campaigns', campaign(['title' => 'Hill Country follow-ups', 'team' => $this->hill->id]))->assertSessionHasNoErrors();
        talkedToFive($this->james);
        $this->actingAs($this->james)->getJson('/api/v1/goals/today')->assertOk();

        // James spent 4,000 points on a session with Dana, the brokerage's mentor; one other session was refunded.
        $dana = User::factory()->withRole(Role::Mentor, $this->lone)->create(['name' => 'Dana Brooks']);
        $points = app(Points::class);
        foreach (['kept', 'refunded'] as $which) {
            $booking = SessionBooking::query()->forceCreate([
                'uuid' => (string) Str::uuid7(), 'student_id' => $this->james->id, 'instructor_id' => $dana->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour(),
                'minutes' => 60, 'topic' => 'Pricing a listing', 'status' => 'confirmed', 'price_cents' => 4000, 'paid_with' => 'points', 'points' => 4000,
            ]);
            $points->fundSession($this->lone, 4000, "session:{$booking->uuid}");
            if ($which === 'refunded') {
                $points->unfundSession($this->lone, 4000, "session:{$booking->uuid}");
            }
        }

        $current = $this->actingAs($this->linda)->getJson('/api/v1/organisation/rewards')->assertOk()->json('data.statements.current');
        expect($current)->toMatchArray(['month' => '2026-11', 'campaign_points' => 20, 'session_points' => 4000, 'total_points' => 4020])
            ->and($current['lines'])->toBe([
                ['kind' => 'campaign', 'label' => 'Hill Country follow-ups', 'team' => 'Hill Country Team', 'count' => 1, 'points' => 20],
                ['kind' => 'sessions', 'label' => 'Dana Brooks', 'team' => null, 'count' => 1, 'points' => 4000],
            ]);

        // On 1 December the month closes, once.
        $this->travelTo(CarbonImmutable::parse('2026-12-01 02:40', 'America/Chicago'));
        $this->artisan('reos:points:statements')->expectsOutputToContain('Closed 1 points statements.')->assertSuccessful();
        $this->artisan('reos:points:statements')->expectsOutputToContain('Closed 0 points statements.')->assertSuccessful();
        $statement = PointsStatement::query()->sole();
        expect($statement->month->toDateString())->toBe('2026-11-01')->and($statement->total_points)->toBe(4020)->and($statement->status)->toBe('due')
            ->and(AuditEvent::query()->where('action', 'points_statement.closed')->count())->toBe(1);

        $this->actingAs($this->linda)->get('/organisation/rewards')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('statements.owed', 4020)->where('statements.statements.0.month', '2026-11')->where('statements.statements.0.lines.1.label', 'Dana Brooks')->where('statements.current.lines', []));

        // REOS marks it paid on the Plan tab: the account comes back up, and it can't be paid twice.
        $ops = User::factory()->superAdmin()->create();
        $this->actingAs($ops)->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->get("/admin/tenants/{$this->lone->id}/plan")->assertOk()->assertInertia(fn (Assert $page) => $page->where('sponsor.points.owed', 4020));
        $this->post("/admin/tenants/{$this->lone->id}/points-statements/{$statement->uuid}/paid", ['note' => 'Invoice 2026-1201'])->assertSessionHasNoErrors();
        $this->post("/admin/tenants/{$this->lone->id}/points-statements/{$statement->uuid}/paid", ['note' => 'Again'])->assertSessionHasErrors('note');
        $ledger = app(Ledger::class);
        expect($statement->fresh()?->status)->toBe('paid')->and($ledger->balance($ledger->organisation($this->lone, 'points')))->toBe(0)
            ->and(AuditEvent::query()->where('action', 'points_statement.paid')->sole()->properties)->toMatchArray(['total_points' => 4020, 'note' => 'Invoice 2026-1201']);
        $this->actingAs($this->linda)->getJson('/api/v1/organisation/rewards')->assertJsonPath('data.statements.owed', 0)->assertJsonPath('data.statements.statements.0.status', 'paid');
    });

    it('makes no statement for a quiet month, and keeps each brokerage to its own', function () {
        $gulf = Organisation::factory()->create(['name' => 'Gulf Coast Homes']);
        app(Points::class)->fundSession($gulf, 1500, 'session:'.Str::uuid7());

        expect(app(PointsStatements::class)->closeAll(CarbonImmutable::parse('2026-12-01')))->toBe(1)
            ->and(PointsStatement::query()->where('organisation_id', $this->lone->id)->exists())->toBeFalse();
        $this->actingAs($this->linda)->getJson('/api/v1/organisation/rewards')->assertJsonPath('data.statements.owed', 0)->assertJsonPath('data.statements.statements', []);

        // Only REOS marks statements paid.
        $statement = PointsStatement::query()->sole();
        $this->actingAs($this->linda)->post("/admin/tenants/{$gulf->id}/points-statements/{$statement->uuid}/paid", ['note' => 'Paid'])->assertForbidden();
    });
});
