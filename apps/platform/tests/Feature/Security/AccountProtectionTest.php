<?php

declare(strict_types=1);

use App\Identity\DeviceInfo;
use App\Models\AuditEvent;
use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use App\Services\Identity\DeviceSessions;
use App\Services\Identity\FailedSignIns;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

/*
| S23.17, security review gaps 3–5: guessing passwords from many addresses,
| finding out who has an account, and what a changed password switches off.
*/

function protectionToken(User $user, string $device): string
{
    return app(DeviceSessions::class)->issue($user, new DeviceInfo($device, 'Pixel 9', 'android'), 'phone', false)['token'];
}

describe('guessing one account from many addresses (gap 3)', function () {
    it('pauses password sign-in after ten wrong passwords from anywhere and tells the owner once', function () {
        Notification::fake();
        $user = User::factory()->create(['email' => 'grace@example.com']);

        foreach (range(1, FailedSignIns::LIMIT) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])
                ->post('/login', ['email' => 'Grace@Example.com', 'password' => 'wrong-'.$i])
                ->assertSessionHasErrors('email');
        }

        Notification::assertSentToTimes($user, AccountSecurityNotice::class, 1);
        Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $n) => $n->event === AccountSecurityNotice::FAILED_SIGN_INS);

        // Even the right password from a new address waits out the hour.
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])
            ->post('/login', ['email' => 'grace@example.com', 'password' => 'password'])
            ->assertTooManyRequests();
        $this->assertGuest();
    });

    it('starts the count again after a successful sign-in', function () {
        $user = User::factory()->create();

        foreach (range(1, 3) as $i) {
            $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])->post('/login', ['email' => $user->email, 'password' => 'nope']);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])->post('/login', ['email' => $user->email, 'password' => 'password']);

        expect(app(FailedSignIns::class)->paused($user->email))->toBeFalse()
            ->and(RateLimiter::attempts('sign-in-failures:'.hash('sha256', strtolower($user->email))))->toBe(0);
    });

    it('limits registering, asking for reset links and resetting', function () {
        Notification::fake();

        foreach (range(1, 5) as $i) {
            $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertRedirect();
        }
        $this->post('/forgot-password', ['email' => 'someone@example.com'])->assertTooManyRequests();

        foreach (range(1, 5) as $i) {
            $this->post('/reset-password', ['token' => 'x', 'email' => 'someone@example.com', 'password' => 'p', 'password_confirmation' => 'p']);
        }
        $this->post('/reset-password', ['token' => 'x', 'email' => 'someone@example.com', 'password' => 'p', 'password_confirmation' => 'p'])->assertTooManyRequests();
    });

    it('gives registering its own limiter', function () {
        expect(app('router')->getRoutes()->getByName('register.store')?->gatherMiddleware())->toContain('throttle:register')
            ->and(app('router')->getRoutes()->getByName('password.email')?->gatherMiddleware())->toContain('throttle:password-email')
            ->and(app('router')->getRoutes()->getByName('password.update')?->gatherMiddleware())->toContain('throttle:password-reset');
    });
});

describe('who has an account (gap 4)', function () {
    it('answers "forgot password" the same way for any email', function () {
        Notification::fake();
        $user = User::factory()->create();
        $generic = __('identity.security.resetLinkSent');

        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasNoErrors()->assertSessionHas('status', $generic);
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()->assertSessionHas('status', $generic);
        $this->postJson('/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->assertJsonPath('message', $generic);

        Notification::assertSentTo($user, ResetPassword::class);
    });
});

describe('a changed password (gap 5)', function () {
    it('signs every phone out, replaces "remember me" and tells the owner', function () {
        Notification::fake();
        $user = User::factory()->create();
        $phone = protectionToken($user, '0f8fad5b-d9cb-469f-a165-70867728950e');
        protectionToken($user, '1f8fad5b-d9cb-469f-a165-70867728950f');
        $remember = $user->getRememberToken();

        $this->actingAs($user)->from(route('security.edit'))->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        expect($user->refresh()->tokens()->count())->toBe(0)
            ->and($user->getRememberToken())->not->toBe($remember)
            ->and(AuditEvent::query()->where('action', 'auth.password_changed')->count())->toBe(1)
            ->and(AuditEvent::query()->where('action', 'auth.device_revoked')->count())->toBe(2);
        Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $n) => $n->event === AccountSecurityNotice::PASSWORD_CHANGED);

        app('auth')->forgetGuards();
        $this->withToken($phone)->getJson('/api/v1/me')->assertUnauthorized();
    });

    it('signs other browsers out on their next request and keeps this one', function () {
        $user = User::factory()->create();

        // Another browser signed in earlier: its session holds the old password hash.
        $this->actingAs($user)->withSession(['password_hash_web' => $user->getAuthPassword()])->get('/dashboard')->assertOk();
        $old = $user->getAuthPassword();
        $user->forceFill(['password' => 'new-password'])->save();

        $this->withSession(['password_hash_web' => $old])->get('/dashboard')->assertRedirect('/login');
    });

    it('signs everyone out after a reset by link and tells the owner', function () {
        Notification::fake();
        $user = User::factory()->create();
        protectionToken($user, '0f8fad5b-d9cb-469f-a165-70867728950e');
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasNoErrors();

        expect($user->refresh()->tokens()->count())->toBe(0)
            ->and(AuditEvent::query()->where('action', 'auth.password_reset')->count())->toBe(1);
        Notification::assertSentTo($user, AccountSecurityNotice::class, fn (AccountSecurityNotice $n) => $n->event === AccountSecurityNotice::PASSWORD_RESET);
    });
});
