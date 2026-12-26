<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Notifications\AccountSecurityNotice;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * What happens after a password is changed or reset (S23.17, security review
 * gap 5): every other way in stops working, and the owner is told.
 *
 * - Other browsers: AuthenticateSession (web group) signs them out on their
 *   next request, because the password hash in their session no longer
 *   matches. With database sessions, their rows are also deleted now.
 * - "Remember me" cookies: the remember token is replaced.
 * - Phones and tablets: their API tokens are revoked (audited one by one),
 *   except the one making the change, if any.
 */
final readonly class PasswordChanges
{
    public function __construct(private DeviceSessions $devices, private AuditLogger $audit) {}

    public function changed(User $user, string $event, ?string $keepSession = null, ?PersonalAccessToken $keepToken = null): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        foreach ($this->devices->list($user) as $token) {
            if ($keepToken === null || $token->id !== $keepToken->id) {
                $this->devices->revoke($user, $token, 'password_changed');
            }
        }

        if (config('session.driver') === 'database') {
            DB::table(config()->string('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($keepSession !== null, fn ($query) => $query->where('id', '!=', $keepSession))
                ->delete();
        }

        $this->audit->record($event === AccountSecurityNotice::PASSWORD_RESET ? 'auth.password_reset' : 'auth.password_changed', 'user', (string) $user->id, [], $user);

        $user->notify(new AccountSecurityNotice($event));
    }
}
