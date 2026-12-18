<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bookings;

use App\Http\Controllers\Api\Bookings\BookingController;
use App\Http\Controllers\Controller;
use App\Models\SessionOffer;
use App\Models\User;
use App\Models\VideoSession;
use App\Sessions\SessionBookings;
use App\Video\VideoSessions;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Booking 1-on-1 sessions on the web (A10.2a): instructors, one instructor's slots, and an instructor's hours. */
final class BookingsPageController extends Controller
{
    public function index(#[CurrentUser] User $user, SessionBookings $bookings, VideoSessions $sessions): Response
    {
        $mine = $bookings->for($user);
        $booked = array_filter(array_column($mine, 'session'));

        return Inertia::render('bookings/index', [
            'instructors' => $bookings->offers(),
            'bookings' => $mine,
            // Sessions coming up that weren't booked here (a session an instructor
            // set up, a live class), so "Your sessions" lists them too (S23.8, B127).
            'upcoming' => $sessions->for($user)
                ->filter(static fn (VideoSession $s): bool => in_array($s->status, [VideoSession::SCHEDULED, VideoSession::LIVE], true)
                    && $s->ends_at->isFuture() && ! in_array($s->uuid, $booked, true))
                ->map(static fn (VideoSession $s): array => [
                    'id' => $s->uuid, 'title' => $s->title, 'host' => $s->host->name, 'starts_at' => $s->starts_at->toIso8601String(),
                    'minutes' => (int) $s->starts_at->diffInMinutes($s->ends_at),
                ])->values()->all(),
            'can_teach' => $sessions->canHost($user),
        ]);
    }

    public function instructor(int $user, SessionBookings $bookings): Response
    {
        $offer = SessionOffer::query()->where('user_id', $user)->where('active', true)->firstOrFail();

        return Inertia::render('bookings/instructor', [
            'instructor' => $bookings->offers($user)[0],
            'slots' => ['30' => $bookings->slots($offer, 30), '60' => $bookings->slots($offer, 60)],
        ]);
    }

    public function hours(#[CurrentUser] User $user, VideoSessions $sessions, SessionBookings $bookings): Response
    {
        abort_unless($sessions->canHost($user), 403);

        return Inertia::render('bookings/hours', ['offer' => BookingController::offerRow(SessionOffer::query()->where('user_id', $user->id)->first()), 'limits' => $bookings->limitsFor($user)]);
    }
}
