<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Feedback\AgentFeedbacks;
use App\Models\AgentFeedback;
use App\Models\AuditEvent;
use App\Models\Deal;
use App\Models\PrivacyRequest;
use App\Models\ProviderCategory;
use App\Models\ProviderProfile;
use App\Models\ProviderRequest;
use App\Models\ProviderReview;
use App\Models\User;
use App\Notifications\PrivacyDeadlinesDue;
use App\Notifications\PrivacyRequestUpdated;
use App\Notifications\ReportDecided;
use App\Services\Privacy\PrivacyRequests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* Moderation of provider reviews and agent feedback, and TDPSA appeals and deadlines (B18.1a, ADR 0092). */

beforeEach(function () {
    Notification::fake();
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
    $this->patelUser = User::factory()->withRole(Role::Provider)->create(['name' => 'Ravi Patel']);
    $this->patel = ProviderProfile::query()->create([
        'user_id' => $this->patelUser->id, 'provider_category_id' => ProviderCategory::query()->where('key', 'home-inspector')->value('id'),
        'status' => ProviderProfile::LIVE, 'live_at' => now(), 'tier' => 'pro', 'business_name' => 'Patel Inspections', 'welcomed_at' => now(),
        'published' => ['bio' => 'Patel Inspections serves Katy.', 'services' => [], 'specialities' => [], 'response_hours' => 2], 'published_at' => now(),
    ]);
    $this->james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
    $this->ava = User::factory()->withRole(Role::Agent)->create(['name' => 'Ava Martinez']);
    $review = fn (User $agent, int $rating, string $body) => ProviderReview::query()->create([
        'uuid' => (string) Str::uuid7(), 'provider_profile_id' => $this->patel->id, 'agent_id' => $agent->id, 'rating' => $rating, 'body' => $body,
        'provider_request_id' => ProviderRequest::query()->create(['uuid' => (string) Str::uuid7(), 'provider_profile_id' => $this->patel->id, 'provider_id' => $this->patelUser->id,
            'agent_id' => $agent->id, 'status' => ProviderRequest::ACCEPTED, 'expires_at' => now()->addDays(14), 'responded_at' => now()->subDays(40)])->id,
    ]);
    $this->good = $review($this->james, 5, 'Thorough report the same day.');
    $this->bad = $review($this->ava, 1, 'Worst ever, ask me why.');
});

describe('provider reviews', function () {
    it('lets a provider report a review, which RealPod removes with a note (the carried-in moderation)', function () {
        $this->actingAs($this->patelUser, 'sanctum')->getJson('/api/v1/provider/reviews')->assertOk()->assertJsonPath('data.average', 3)->assertJsonPath('data.count', 2);
        $this->actingAs($this->patelUser, 'sanctum')->postJson("/api/v1/provider/reviews/{$this->bad->uuid}/report", ['reason' => 'Not about an inspection.'])->assertOk()
            ->assertJsonPath('data.reviews.0.reported', true);
        // Still up while REOS decides.
        $this->actingAs($this->james, 'sanctum')->getJson("/api/v1/providers/{$this->patel->id}/network")->assertOk()->assertJsonCount(2, 'data.reviews');

        $this->actingAs($this->ops)->get('/admin/moderation')->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/moderation/index')
            ->where('waiting.0.kind', 'provider_review')->where('waiting.0.reason', 'Not about an inspection.')->where('waiting.0.about', 'Patel Inspections'));
        $this->actingAs($this->ops)->patch("/admin/moderation/provider_review/{$this->bad->uuid}", ['decision' => 'remove'])->assertSessionHasErrors('note');
        $this->actingAs($this->ops)->patch("/admin/moderation/provider_review/{$this->bad->uuid}", ['decision' => 'remove', 'note' => 'It isn’t about the service.'])->assertRedirect();

        expect($this->bad->refresh()->moderation)->toBe('removed');
        Notification::assertSentTo($this->patelUser, ReportDecided::class, fn (ReportDecided $n) => $n->decision === 'removed');
        expect(AuditEvent::query()->where('action', 'moderation.decided')->sole()->properties['after'])->toBe('removed');
        $this->actingAs($this->james, 'sanctum')->getJson("/api/v1/providers/{$this->patel->id}/network")->assertOk()->assertJsonCount(1, 'data.reviews')->assertJsonPath('data.rating.average', 5);
        $this->actingAs($this->patelUser, 'sanctum')->getJson('/api/v1/provider/reviews')->assertJsonPath('data.average', 5)->assertJsonPath('data.reviews.0.decision', 'removed');
        // Decided once.
        $this->actingAs($this->patelUser, 'sanctum')->deleteJson("/api/v1/provider/reviews/{$this->bad->uuid}/report")->assertUnprocessable();
        $this->actingAs($this->ops)->patch("/admin/moderation/provider_review/{$this->bad->uuid}", ['decision' => 'keep'])->assertSessionHasErrors('decision');
    });

    it('shows the provider their reviews on the web, with Report and Take back', function () {
        $this->actingAs($this->patelUser)->get('/provider/reviews')->assertOk()->assertInertia(fn (Assert $page) => $page->component('provider/reviews')
            ->where('reviews.average', 3)->has('reviews.reviews', 2));
        $this->actingAs($this->patelUser)->post("/provider/reviews/{$this->bad->uuid}/report", ['reason' => 'Not about an inspection.'])->assertRedirect();
        expect($this->bad->refresh()->reported_at)->not->toBeNull();
        $this->actingAs($this->patelUser)->delete("/provider/reviews/{$this->bad->uuid}/report")->assertRedirect();
        expect($this->bad->refresh()->reported_at)->toBeNull();
    });

    it('keeps another provider and agents out', function () {
        $other = User::factory()->withRole(Role::Provider)->create();
        $this->actingAs($other, 'sanctum')->postJson("/api/v1/provider/reviews/{$this->bad->uuid}/report", ['reason' => 'x'])->assertNotFound();
        $this->actingAs($this->james)->get('/admin/moderation')->assertForbidden();
    });
});

describe('agent feedback', function () {
    it('counts a reported rating again once RealPod keeps it', function () {
        $priya = User::factory()->withRole(Role::Agent)->create(['name' => 'Priya Shah']);
        $deal = Deal::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $this->james->id, 'source' => 'reos', 'property' => '88 Oak Ridge Dr', 'side' => 'sell', 'stage' => 'closed', 'closed_at' => now()->subDays(3), 'parties' => [], 'documents' => []]);
        $feedback = AgentFeedback::query()->create(['uuid' => (string) Str::uuid7(), 'deal_id' => $deal->id, 'rater_id' => $this->james->id, 'ratee_id' => $priya->id,
            'communication' => 2, 'responsiveness' => 2, 'professionalism' => 3, 'comment' => 'Slow to send the amendment.', 'reported_at' => now(), 'report_reason' => 'The lender was late.']);

        $this->actingAs($this->ops)->patch("/admin/moderation/agent_feedback/{$feedback->uuid}", ['decision' => 'keep'])->assertRedirect();

        expect($feedback->refresh()->moderation)->toBe('kept')
            ->and(AgentFeedbacks::counting(AgentFeedback::query()->where('ratee_id', $priya->id))->count())->toBe(1);
        Notification::assertSentTo($priya, ReportDecided::class, fn (ReportDecided $n) => $n->decision === 'kept');
        $this->actingAs($priya)->postJson("/api/v1/feedback/{$feedback->uuid}/report", ['reason' => 'Again'])->assertUnprocessable();
    });
});

describe('TDPSA appeals and deadlines', function () {
    it('lets a declined request be appealed and answered in writing within 60 days', function () {
        $rosa = User::factory()->withRole(Role::Agent)->create(['name' => 'Rosa Lima', 'email' => 'rosa@example.com']);
        $request = PrivacyRequest::query()->create(['user_id' => $rosa->id, 'name' => 'Rosa Lima', 'email' => 'rosa@example.com', 'kind' => PrivacyRequest::CORRECT, 'details' => 'My licence date is wrong.',
            'status' => PrivacyRequest::DECLINED, 'due_at' => now()->addDays(20), 'response' => 'TREC’s record shows this date.', 'completed_at' => now()->subDay()]);

        $this->actingAs($rosa)->from('/settings/profile')->post("/settings/privacy/{$request->id}/appeal", ['reason' => 'TREC corrected it last week.'])->assertRedirect('/settings/profile');
        expect($request->refresh()->appeal_status)->toBe('open')->and($request->appeal_due_at?->toDateString())->toBe(now()->addDays(60)->toDateString());
        Notification::assertSentTo($rosa, PrivacyRequestUpdated::class);
        $this->actingAs($rosa)->post("/settings/privacy/{$request->id}/appeal", ['reason' => 'Again'])->assertSessionHasErrors('request');
        $this->actingAs(User::factory()->create())->post("/settings/privacy/{$request->id}/appeal", ['reason' => 'x'])->assertNotFound();

        $admin = $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()]);
        $admin->get('/admin/compliance')->assertInertia(fn (Assert $page) => $page->where('privacy.0.appeal.status', 'open')->where('privacy.0.appeal.reason', 'TREC corrected it last week.'));
        $admin->patch("/admin/compliance/privacy/{$request->id}", ['action' => 'uphold'])->assertSessionHasErrors('note');
        $admin->patch("/admin/compliance/privacy/{$request->id}", ['action' => 'uphold', 'note' => 'TREC’s file still shows the old date.'])->assertRedirect();

        expect($request->refresh()->appeal_status)->toBe('upheld');
        Notification::assertSentTo($rosa, PrivacyRequestUpdated::class, function (PrivacyRequestUpdated $n) use ($rosa) {
            $mail = $n->toMail($rosa);

            return $mail->actionUrl === PrivacyRequests::AG_COMPLAINTS;
        });
        expect(AuditEvent::query()->whereIn('action', ['privacy.appealed', 'privacy.appeal_decided'])->count())->toBe(2);
        $this->actingAs($rosa)->get('/settings/profile')->assertInertia(fn (Assert $page) => $page->where('privacyRequests.0.appeal.status', 'upheld')->where('privacyRequests.0.can_appeal', false));
    });

    it('reopens a request when the appeal is reversed, and refuses a late appeal', function () {
        $rosa = User::factory()->withRole(Role::Agent)->create(['email' => 'rosa@example.com']);
        $late = PrivacyRequest::query()->create(['user_id' => $rosa->id, 'email' => 'rosa@example.com', 'kind' => PrivacyRequest::CORRECT, 'status' => PrivacyRequest::DECLINED, 'due_at' => now()->subDays(70), 'completed_at' => now()->subDays(61)]);
        $this->actingAs($rosa)->post("/settings/privacy/{$late->id}/appeal", ['reason' => 'x'])->assertSessionHasErrors('request');

        $request = PrivacyRequest::query()->create(['user_id' => $rosa->id, 'email' => 'rosa@example.com', 'kind' => PrivacyRequest::CORRECT, 'status' => PrivacyRequest::DECLINED, 'due_at' => now(), 'completed_at' => now()]);
        $this->actingAs($rosa)->post("/settings/privacy/{$request->id}/appeal", ['reason' => 'Please look again.']);
        $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()])->patch("/admin/compliance/privacy/{$request->id}", ['action' => 'reverse', 'note' => 'You’re right; correcting it now.'])->assertRedirect();

        expect($request->refresh())->status->toBe(PrivacyRequest::IN_PROGRESS)->appeal_status->toBe('reversed')
            ->and($request->due_at->toDateString())->toBe(now()->addDays(60)->toDateString());
    });

    it('takes opt-out requests, refuses a late extension, and reminds super admins of deadlines', function () {
        $rosa = User::factory()->withRole(Role::Agent)->create(['email' => 'rosa@example.com']);
        $this->actingAs($rosa)->post('/settings/privacy', ['kind' => 'opt_out'])->assertSessionHasNoErrors();
        $optOut = PrivacyRequest::query()->where('kind', 'opt_out')->sole();
        expect($optOut->status)->toBe(PrivacyRequest::OPEN);

        $late = PrivacyRequest::query()->create(['user_id' => $rosa->id, 'email' => 'rosa@example.com', 'kind' => PrivacyRequest::CORRECT, 'status' => PrivacyRequest::OPEN, 'due_at' => now()->subDay()]);
        $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()])->patch("/admin/compliance/privacy/{$late->id}", ['action' => 'extend', 'note' => 'Complex'])->assertSessionHasErrors('request');

        $this->artisan('reos:privacy:deadlines')->assertSuccessful();
        // The late one is due; the opt-out (45 days out) isn't yet.
        Notification::assertSentTo($this->ops, PrivacyDeadlinesDue::class, fn (PrivacyDeadlinesDue $n) => $n->due === 1 && $n->late === 1);
    });
});
