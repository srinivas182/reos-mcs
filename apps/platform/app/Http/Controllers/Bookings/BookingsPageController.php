<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bookings;

use App\Authorization\Role;
use App\Http\Controllers\Api\Bookings\BookingController;
use App\Http\Controllers\Controller;
use App\Models\SessionOffer;
use App\Models\User;
use App\Models\VideoSession;
use App\Services\Authorization\ActiveRole;
use App\Sessions\SessionBookings;
use App\Video\VideoSessions;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Booking 1-on-1 sessions on the web (A10.2a): instructors, one instructor's slots, and an instructor's hours. */
final class BookingsPageController extends Controller
{
    public function index(#[CurrentUser] User $user, SessionBookings $bookings, VideoSessions $sessions, ActiveRole $roles): Response
    {
        // Booking as a learner, someone who also mentors sees only what she booked,
        // not the sessions she gives, and never herself as a mentor (S23.15, B361).
        $learner = ! SessionBookings::canTeach($user);
        $mine = array_values(array_filter($bookings->for($user), static fn (array $b): bool => ! $learner || $b['as'] !== 'instructor'));
        $booked = array_filter(array_column($mine, 'session'));

        return Inertia::render('bookings/index', [
            'instructors' => array_values(array_filter($bookings->offersFor($user), static fn (array $o): bool => $o['user_id'] !== $user->id)),
            'bookings' => $mine,
            // Sessions coming up that weren't booked here (a session an instructor
            // set up, a live class), so "Your sessions" lists them too (S23.8, B127).
            'upcoming' => $sessions->for($user)
                ->filter(static fn (VideoSession $s): bool => in_array($s->status, [VideoSession::SCHEDULED, VideoSession::LIVE], true)
                    && (! $learner || $s->host_id !== $user->id)
                    && $s->ends_at->isFuture() && ! in_array($s->uuid, $booked, true))
                ->map(static fn (VideoSession $s): array => [
                    // "with James Miller" isn't said to James himself (S23.13, B289).
                    'id' => $s->uuid, 'title' => $s->title, 'host' => $s->host_id === $user->id ? null : $s->host->name, 'starts_at' => $s->starts_at->toIso8601String(),
                    'minutes' => (int) $s->starts_at->diffInMinutes($s->ends_at),
                ])->values()->all(),
            'can_teach' => $sessions->canHost($user),
            // Candidates book instructors; agents book mentors (S23.13, B289).
            'audience' => $roles->for($user)?->role === Role::Candidate ? 'instructor' : 'mentor',
        ]);
    }

    public function instructor(int $user, SessionBookings $bookings, VideoSessions $sessions, #[CurrentUser] User $viewer): Response
    {
        $offer = SessionOffer::query()->where('user_id', $user)->where('active', true)->firstOrFail();
        // Not a time the learner already has a session (S23.8, B159).
        $mine = $sessions->for($viewer)->filter(static fn (VideoSession $s): bool => in_array($s->status, [VideoSession::SCHEDULED, VideoSession::LIVE], true))
            ->map(static fn (VideoSession $s): array => [$s->starts_at, $s->ends_at])->values()->all();
        $free = static fn (array $slots, int $minutes): array => array_values(array_filter($slots, static function (string $slot) use ($mine, $minutes): bool {
            $start = CarbonImmutable::parse($slot);
            $end = $start->addMinutes($minutes);

            foreach ($mine as [$from, $until]) {
                if ($start->lt($until) && $end->gt($from)) {
                    return false;
                }
            }

            return true;
        }));

        return Inertia::render('bookings/instructor', [
            'instructor' => $bookings->offers($user)[0],
            'slots' => ['30' => $free($bookings->slots($offer, 30), 30), '60' => $free($bookings->slots($offer, 60), 60)],
        ]);
    }

    public function hours(#[CurrentUser] User $user, VideoSessions $sessions, SessionBookings $bookings): Response
    {
        abort_unless($sessions->canHost($user), 403);

        return Inertia::render('bookings/hours', ['offer' => BookingController::offerRow(SessionOffer::query()->where('user_id', $user->id)->first()), 'limits' => $bookings->limitsFor($user)]);
    }
}
