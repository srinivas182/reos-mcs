<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Guessing one account's password from many addresses (S23.17, security
 * review gap 3). The sign-in limit per email and address stops one machine;
 * this counts wrong passwords for an email from anywhere. After LIMIT in an
 * hour, password sign-in for that email pauses for the rest of the hour and
 * the owner is emailed once. A passkey, a phone code or a reset link still
 * work, so the owner is never locked out by someone else's guesses.
 */
final class FailedSignIns
{
    public const int LIMIT = 10;

    public const int WINDOW = 3600;

    public function failed(Failed $event): void
    {
        $email = $this->email($event->credentials['email'] ?? null);

        if ($email === null) {
            return;
        }

        RateLimiter::hit($this->key($email), self::WINDOW);

        if (RateLimiter::attempts($this->key($email)) === self::LIMIT && $event->user instanceof User) {
            $event->user->notify(new AccountSecurityNotice(AccountSecurityNotice::FAILED_SIGN_INS));
        }
    }

    public function succeeded(Login $event): void
    {
        $email = $event->user instanceof User ? $this->email($event->user->email) : null;

        if ($email !== null) {
            RateLimiter::clear($this->key($email));
        }
    }

    public function paused(mixed $email): bool
    {
        $email = $this->email($email);

        return $email !== null && RateLimiter::attempts($this->key($email)) >= self::LIMIT;
    }

    /** Seconds until password sign-in opens again for this email. */
    public function availableIn(mixed $email): int
    {
        $email = $this->email($email);

        return $email === null ? 0 : max(1, RateLimiter::availableIn($this->key($email)));
    }

    private function email(mixed $email): ?string
    {
        return is_string($email) && $email !== '' ? Str::lower(trim($email)) : null;
    }

    private function key(string $email): string
    {
        return 'sign-in-failures:'.hash('sha256', $email);
    }
}
