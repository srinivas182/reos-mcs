<?php

declare(strict_types=1);

namespace App\Sandbox;

use App\Models\User;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Sandboxed accounts (A20.1, ADR 0101): App Store and Google Play reviewers
 * use REOS on production with review accounts. Whatever they do stays among
 * review accounts:
 *
 * - **Messages:** no email, text or push from a sandboxed person reaches
 *   anyone outside the sandbox (checked where every notification picks its
 *   channels).
 * - **Contact:** starting a conversation, a referral, a recruiting invite, a
 *   provider connection or an invitation with someone outside the sandbox is
 *   refused.
 * - **Directories:** sandboxed and real people never see each other.
 */
final readonly class Sandbox
{
    public function __construct(private Auth $auth) {}

    public static function on(?User $user): bool
    {
        return $user !== null && $user->sandbox;
    }

    /** The person acting now, when they're sandboxed. */
    public function actor(): ?User
    {
        $user = $this->auth->guard()->user();

        return $user instanceof User && $user->sandbox ? $user : null;
    }

    /** Whether a message from `$from` (or whoever is acting) may reach `$notifiable`. */
    public function mayDeliver(object $notifiable, ?User $from = null): bool
    {
        $from ??= $this->actor();

        return ! self::on($from) || ($notifiable instanceof User && $notifiable->sandbox);
    }

    /**
     * @param  list<string>  $channels
     * @return list<string>
     */
    public function channels(object $notifiable, array $channels, ?User $from = null): array
    {
        return $this->mayDeliver($notifiable, $from) ? $channels : [];
    }

    /**
     * Refuses contact between a sandboxed person and anyone outside the
     * sandbox (a real person, or an address that isn't an account).
     *
     * @throws ValidationException
     */
    public function guard(User $from, ?User $to, string $field = 'sandbox'): void
    {
        if ($from->sandbox && ($to === null || ! $to->sandbox)) {
            throw ValidationException::withMessages([$field => __('sandbox.refused')]);
        }
    }

    /**
     * Keeps a directory to people on the viewer's side: real people see real
     * people, review accounts see review accounts.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function sameSide(Builder $query, ?User $viewer, string $column = 'users.sandbox'): Builder
    {
        return $query->where($column, self::on($viewer));
    }
}
