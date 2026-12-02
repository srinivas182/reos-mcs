<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Models\Conversation;
use App\Models\Organisation;
use App\Models\Referral;
use App\Models\User;
use App\Notifications\Centre\CentreNotification;
use App\Notifications\Centre\NotificationKind;
use App\Sandbox\Sandbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/* App Store and Google Play review accounts, sandboxed on production (A20.1, ADR 0101). */

beforeEach(function () {
    Notification::fake();
    $this->artisan('reos:review:accounts', ['--password' => 'review-password-2027'])->assertSuccessful();
    $this->reviewAgent = User::query()->where('email', 'review.agent@realpod.app')->sole();
    $this->reviewBroker = User::query()->where('email', 'review.broker@realpod.app')->sole();
    $this->real = User::factory()->withRole(Role::Agent)->create(['email' => 'dev.shah@lonestar.example']);
});

it('creates one sandboxed account per phone role in sandboxed review organisations, with content', function () {
    $accounts = User::query()->where('email', 'like', 'review.%@realpod.app')->orderBy('email')->get();

    expect($accounts->pluck('email')->all())->toBe([
        'review.agent@realpod.app', 'review.broker@realpod.app', 'review.candidate@realpod.app', 'review.instructor@realpod.app', 'review.mentor@realpod.app', 'review.provider@realpod.app',
    ])
        ->and($accounts->every(fn (User $u) => $u->sandbox && $u->email_verified_at !== null && Hash::check('review-password-2027', (string) $u->password)))->toBeTrue()
        ->and(Organisation::query()->where('name', 'like', 'App Review%')->pluck('sandbox')->unique()->all())->toBe([true]);

    $this->actingAs($this->reviewAgent, 'sanctum')->getJson('/api/v1/me')->assertOk()->assertJsonPath('roles.0.organisation.name', 'App Review Realty');
    expect(Conversation::query()->count())->toBe(1);
});

it('refreshes without duplicates, and keeps passwords when asked', function () {
    $this->artisan('reos:review:accounts', ['--keep-password' => true])->doesntExpectOutputToContain('Password')->assertSuccessful();

    expect(User::query()->where('sandbox', true)->count())->toBe(6)
        ->and(Organisation::query()->where('sandbox', true)->count())->toBe(3)
        ->and(Conversation::query()->count())->toBe(1)
        ->and(Hash::check('review-password-2027', (string) $this->reviewAgent->fresh()?->password))->toBeTrue();
});

it('lets review accounts sign in on the web like anyone else', function () {
    $this->post('/login', ['email' => 'review.candidate@realpod.app', 'password' => 'review-password-2027'])->assertRedirect();
    $this->assertAuthenticated();
});

it('refuses contact between a review account and a real person', function () {
    $refer = fn (string $to) => $this->actingAs($this->reviewAgent, 'sanctum')->postJson('/api/v1/referrals', [
        'to_name' => 'Someone', 'to_email' => $to, 'client_name' => 'Elena Torres', 'client_email' => 'elena@example.com', 'kind' => 'buyer', 'client_agreed' => true,
    ]);

    $refer('dev.shah@lonestar.example')->assertUnprocessable()->assertJsonValidationErrors(['to_email' => 'Review accounts can only reach other review accounts.']);
    $refer('somebody@outside.example')->assertUnprocessable();
    $refer('review.mentor@realpod.app')->assertOk();
    expect(Referral::query()->count())->toBe(1);

    expect(fn () => app(Sandbox::class)->guard($this->reviewBroker, $this->real))->toThrow(ValidationException::class);
});

it('keeps every message from a review account inside the sandbox', function () {
    $note = new class extends CentreNotification
    {
        public function kind(): NotificationKind
        {
            return NotificationKind::Announcement;
        }

        public function inbox(object $notifiable): array
        {
            return ['title' => 'Hello', 'body' => null, 'url' => null];
        }
    };

    $this->actingAs($this->reviewAgent);
    expect($note->via($this->real))->toBe([])
        ->and($note->via(Notification::route('mail', 'someone@outside.example')))->toBe([])
        ->and($note->via($this->reviewBroker))->not->toBe([]);

    // Real people are unaffected.
    $this->actingAs($this->real);
    expect($note->via(Notification::route('mail', 'someone@outside.example')))->toBe(['mail']);
});

it('keeps directories to one side: real people never see review accounts', function () {
    $sandbox = app(Sandbox::class);

    expect($sandbox->sameSide(User::query()->where('email', 'like', '%'), $this->real)->pluck('email')->all())->not->toContain('review.agent@realpod.app')
        ->and($sandbox->sameSide(User::query(), $this->reviewAgent)->pluck('sandbox')->unique()->all())->toBe([true]);
});
