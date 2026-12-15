<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Notifications\Centre\Preferences;
use App\Support\PersonTimezone;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Times in the person's own zone (S23.5, B090): the browser's zone (the
 * `reos_tz` cookie) becomes the account's until the person picks one in
 * Settings › Notifications. Checked once per zone per session.
 */
final class FollowBrowserTimezone
{
    public function __construct(private Preferences $preferences) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $zone = $request->cookie(PersonTimezone::COOKIE);

        if ($user instanceof User && is_string($zone) && $request->hasSession() && $request->session()->get('reos_tz_followed') !== $zone) {
            $this->preferences->adopt($user, $zone);
            $request->session()->put('reos_tz_followed', $zone);
        }

        return $next($request);
    }
}
