<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's AuthenticateSession (S23.17): a session whose stored password
 * hash no longer matches is signed out, so a password change or reset ends
 * every other browser. Routes that sign in with a phone token (broadcast
 * authorisation accepts both) have no session guard and are left alone.
 */
final class AuthenticateWebSession extends AuthenticateSession
{
    /**
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     */
    public function handle($request, Closure $next): Response
    {
        if (! $this->auth->guard() instanceof SessionGuard) {
            /** @var Response */
            return $next($request);
        }

        // The hash belongs to whoever was signed in when it was stored. When a
        // sign-in changes who that is, the new person's hash is stored afresh.
        $user = $request->user();
        $owner = 'password_hash_user_'.$this->auth->getDefaultDriver();

        if ($user !== null && $request->hasSession() && $request->session()->get($owner) !== $user->getAuthIdentifier()) {
            $request->session()->forget('password_hash_'.$this->auth->getDefaultDriver());
            $request->session()->put($owner, $user->getAuthIdentifier());
        }

        /** @var Response */
        return parent::handle($request, $next);
    }
}
