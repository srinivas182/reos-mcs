<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * When someone last used RealPod, on the website or the phone app (S23.12,
 * B260). Mentors, brokers and Agents and deals read it to see who has gone
 * quiet; it was only ever set by the demo data. Written at most every 15
 * minutes, without touching `updated_at` or firing model events.
 */
final class RecordLastActive
{
    public const EVERY_MINUTES = 15;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(self::EVERY_MINUTES)))) {
            $now = Carbon::now();
            User::query()->whereKey($user->id)->toBase()->update(['last_active_at' => $now]);
            $user->last_active_at = $now;
        }

        return $next($request);
    }
}
