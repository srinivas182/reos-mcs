<?php

declare(strict_types=1);

namespace App\Video;

use App\Authorization\Membership;
use App\Authorization\Role;
use App\Events\Video\SessionEnded;
use App\Messaging\Contacts;
use App\Messaging\Realtime;
use App\Models\Organisation;
use App\Models\Pod;
use App\Models\User;
use App\Models\VideoSession;
use App\Models\VideoSessionParticipant;
use App\Notifications\SessionBooked;
use App\Notifications\SessionStarting;
use App\Services\Authorization\Memberships;
use App\Video\Classes\ClassReports;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Video sessions (B6.3, ADR 0024). Instructors and mentors schedule a
 * 1-on-1 session or a live class with people they work with (the same
 * relationships as Messages); everyone in it can join from five minutes
 * before the start; at the booked end the room closes for everyone.
 * Booking, payment and availability arrive with the marketplace sprints.
 *
 * @phpstan-import-type SessionData from SessionPresenter
 */
final readonly class VideoSessions
{
    /** Lengths offered, in minutes. */
    public const LENGTHS = [15, 30, 45, 60, 90, 120];

    /** "Starting soon" goes out this many minutes before. */
    public const REMIND_MINUTES = 10;

    public function __construct(
        private Memberships $memberships,
        private Contacts $contacts,
        private LiveKit $livekit,
    ) {}

    /** The organisation the person hosts sessions for, if they teach or mentor. */
    public function hostOrganisation(User $user): ?Organisation
    {
        $membership = array_values(array_filter($this->memberships->of($user), static fn (Membership $m): bool => in_array($m->role, [Role::Instructor, Role::Mentor], true)))[0] ?? null;

        return $membership?->organisation;
    }

    public function canHost(User $user): bool
    {
        return $this->hostOrganisation($user) !== null;
    }

    /**
     * @param  array{kind: string, title: string, agenda: string|null, starts_at: CarbonImmutable, minutes: int, guests: list<int>}  $plan
     */
    public function schedule(User $host, array $plan): VideoSession
    {
        $organisation = $this->hostOrganisation($host);

        if ($organisation === null) {
            throw ValidationException::withMessages(['guests' => __('sessions.errors.notHost')]);
        }

        $allowed = array_column($this->contacts->for($host), 'id');
        $guests = array_values(array_unique($plan['guests']));

        if ($guests === [] || array_diff($guests, $allowed) !== []) {
            throw ValidationException::withMessages(['guests' => __('sessions.errors.guests')]);
        }

        if ($plan['kind'] === VideoSession::ONE_ON_ONE && count($guests) !== 1) {
            throw ValidationException::withMessages(['guests' => __('sessions.errors.oneGuest')]);
        }

        // Stored in UTC whatever zone the time came in.
        $starts = $plan['starts_at']->utc();
        $ends = $starts->addMinutes($plan['minutes']);

        if ($starts->lessThan(now()->subMinute())) {
            throw ValidationException::withMessages(['starts_at' => __('sessions.errors.past')]);
        }

        if ($this->overlaps($host, $starts, $ends)) {
            throw ValidationException::withMessages(['starts_at' => __('sessions.errors.overlap')]);
        }

        $session = DB::transaction(function () use ($host, $organisation, $plan, $starts, $ends, $guests): VideoSession {
            $session = VideoSession::query()->create([
                'uuid' => (string) Str::uuid(),
                'organisation_id' => $organisation->id,
                'host_id' => $host->id,
                'kind' => $plan['kind'],
                'title' => $plan['title'],
                'agenda' => $plan['agenda'],
                'starts_at' => $starts,
                'ends_at' => $ends,
            ]);

            $session->participants()->create(['user_id' => $host->id, 'role' => VideoSessionParticipant::HOST]);

            foreach ($guests as $guest) {
                $session->participants()->create(['user_id' => $guest, 'role' => VideoSessionParticipant::GUEST]);
            }

            return $session;
        });

        Notification::send($this->people($session, except: $host->id), new SessionBooked($session, SessionBooked::BOOKED));

        return $session;
    }

    public function cancel(User $user, VideoSession $session): void
    {
        $this->ensureHost($user, $session);

        if ($session->over() || $session->status === VideoSession::LIVE) {
            throw ValidationException::withMessages(['session' => __('sessions.errors.cannotCancel')]);
        }

        $session->forceFill(['status' => VideoSession::CANCELLED])->save();
        Notification::send($this->people($session, except: $user->id), new SessionBooked($session, SessionBooked::CANCELLED));
    }

    /**
     * Sessions the person is in: coming up first, then the last month.
     *
     * @return Collection<int, VideoSession>
     */
    public function for(User $user): Collection
    {
        return VideoSession::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->where('ends_at', '>=', now()->subDays(30))
            ->with(['host', 'participants.user'])
            ->orderBy('starts_at')
            ->get();
    }

    /**
     * The next session the person is in, for Home and Today.
     *
     * @return SessionData|null
     */
    public function next(User $user, ?int $school = null): ?array
    {
        $session = VideoSession::query()
            // A school admin also sees the school's live classes (S23.12, B246).
            ->where(fn ($q) => $q->whereHas('participants', fn ($p) => $p->where('user_id', $user->id))
                ->when($school !== null, fn ($q) => $q->orWhere(fn ($o) => $o->where('organisation_id', $school)->where('kind', VideoSession::LIVE_CLASS))))
            ->whereIn('status', [VideoSession::SCHEDULED, VideoSession::LIVE])
            ->where('ends_at', '>', now())
            ->with(['host', 'participants.user'])
            ->orderBy('starts_at')
            ->first();

        return $session === null ? null : SessionPresenter::present($session, $user);
    }

    public function participant(VideoSession $session, User $user): ?VideoSessionParticipant
    {
        return $session->participants()->where('user_id', $user->id)->first();
    }

    /** Only people in the session see it; to anyone else it doesn't exist. */
    public function ensureParticipant(VideoSession $session, User $user): VideoSessionParticipant
    {
        return $this->participant($session, $user) ?? throw new NotFoundHttpException;
    }

    /**
     * Entering the room: from five minutes before the start until the end.
     *
     * @return array{simulated: bool, url: string|null, token: string|null, ends_at: string}
     */
    public function join(VideoSession $session, User $user): array
    {
        $participant = $this->ensureParticipant($session, $user);

        if (! $session->open()) {
            throw ValidationException::withMessages(['session' => __($session->over() ? 'sessions.errors.over' : 'sessions.errors.notYet')]);
        }

        if (! $this->livekit->available()) {
            throw ValidationException::withMessages(['session' => __('sessions.errors.unavailable')]);
        }

        // While it's being recorded, only people who agreed may come in (B6.3c).
        if (! app(SessionRecordings::class)->mayJoin($session, $user)) {
            throw ValidationException::withMessages(['recording' => __('sessions.recording.errors.agreeFirst')]);
        }

        $now = now();
        // Back in after a dropped connection: count the time until now first.
        $this->countPresence($session, $participant);
        $participant->forceFill([
            'first_joined_at' => $participant->first_joined_at ?? $now,
            'last_joined_at' => $now,
            'joins' => $participant->joins + 1,
            'in_room' => true,
        ])->save();

        if ($session->status === VideoSession::SCHEDULED) {
            $session->forceFill(['status' => VideoSession::LIVE, 'started_at' => $now])->save();
        }

        $room = $this->livekit->join($session, $user, $participant->role, $participant->on_stage);

        return [
            'simulated' => $room === null,
            'url' => $room['url'] ?? null,
            'token' => $room['token'] ?? null,
            'ends_at' => $session->ends_at->toIso8601String(),
        ];
    }

    /** Someone left the room (their Leave, or LiveKit says they're gone). */
    public function leave(VideoSession $session, User $user): void
    {
        $participant = $this->ensureParticipant($session, $user);
        $this->countPresence($session, $participant);
        $participant->forceFill(['in_room' => false])->save();
    }

    /**
     * Seat time (A10.2b): adds the time since the person last came in,
     * counted only between the booked start and end.
     */
    public function countPresence(VideoSession $session, VideoSessionParticipant $participant): void
    {
        if (! $participant->in_room || $participant->last_joined_at === null) {
            return;
        }

        $from = $participant->last_joined_at->max($session->starts_at);
        $to = now()->toImmutable()->min($session->ends_at);
        $seconds = (int) $from->diffInSeconds($to, false);

        if ($seconds > 0) {
            $participant->forceFill(['seconds_present' => $participant->seconds_present + $seconds, 'last_joined_at' => now()])->save();
        }
    }

    /** The host ends it early, or the booked end arrives. */
    public function end(VideoSession $session, ?User $by = null): void
    {
        if ($by !== null) {
            $this->ensureHost($by, $session);
        }

        if (in_array($session->status, [VideoSession::ENDED, VideoSession::CANCELLED], true)) {
            return;
        }

        $session->forceFill(['status' => VideoSession::ENDED, 'ended_at' => now()])->save();
        // Recording stops with the room (B6.3c); nobody is in it any more.
        app(SessionRecordings::class)->sessionEnded($session);
        foreach ($session->participants()->where('in_room', true)->get() as $participant) {
            $this->countPresence($session, $participant);
        }

        $session->participants()->update(['in_room' => false, 'hand_raised_at' => null]);
        $this->livekit->close($session);
        $ids = [];

        foreach ($session->participants()->orderBy('id')->pluck('user_id') as $id) {
            $ids[] = is_numeric($id) ? (int) $id : 0;
        }

        Realtime::send(new SessionEnded($session, $ids));
        // A CE class's report is ready for the instructor (A10.2c).
        app(ClassReports::class)->prepare($session);
    }

    /** Ends every session whose booked end has come (`reos:sessions:tick`, every minute). */
    public function endDue(): int
    {
        $due = VideoSession::query()->whereIn('status', [VideoSession::SCHEDULED, VideoSession::LIVE])->where('ends_at', '<=', now())->get();

        foreach ($due as $session) {
            $this->end($session);
        }

        return $due->count();
    }

    /** "Starting in 10 minutes" to everyone in it, once. */
    public function remindDue(): int
    {
        $due = VideoSession::query()->where('status', VideoSession::SCHEDULED)->whereNull('reminded_at')
            ->where('starts_at', '<=', now()->addMinutes(self::REMIND_MINUTES))->where('starts_at', '>', now()->subMinutes(self::REMIND_MINUTES))
            ->get();

        foreach ($due as $session) {
            $session->forceFill(['reminded_at' => now()])->save();
            Notification::send($this->people($session), new SessionStarting($session));
        }

        return $due->count();
    }

    /** Session notes (screen 16): shared by everyone in the session. */
    public function saveNotes(VideoSession $session, User $user, ?string $notes): void
    {
        $this->ensureParticipant($session, $user);

        if ($session->status === VideoSession::CANCELLED) {
            throw ValidationException::withMessages(['notes' => __('sessions.errors.cancelled')]);
        }

        $session->forceFill(['notes' => $notes, 'notes_updated_by' => $user->id, 'notes_updated_at' => now()])->save();
    }

    private function ensureHost(User $user, VideoSession $session): void
    {
        $participant = $this->ensureParticipant($session, $user);

        if ($participant->role !== VideoSessionParticipant::HOST) {
            throw ValidationException::withMessages(['session' => __('sessions.errors.hostOnly')]);
        }
    }

    private function overlaps(User $host, CarbonImmutable $starts, CarbonImmutable $ends): bool
    {
        return VideoSession::query()->where('host_id', $host->id)->whereIn('status', [VideoSession::SCHEDULED, VideoSession::LIVE])
            ->where('starts_at', '<', $ends)->where('ends_at', '>', $starts)->exists();
    }

    /**
     * A 1-on-1 session a student booked (A10.2a): the booking is the
     * permission, so the host's contacts aren't checked; the time was
     * already checked against the host's hours and sessions.
     */
    public function booked(User $host, User $guest, string $title, ?string $agenda, CarbonImmutable $starts, int $minutes): VideoSession
    {
        $session = DB::transaction(function () use ($host, $guest, $title, $agenda, $starts, $minutes): VideoSession {
            $session = VideoSession::query()->create([
                'uuid' => (string) Str::uuid(), 'organisation_id' => $this->hostOrganisation($host)?->id, 'host_id' => $host->id, 'kind' => VideoSession::ONE_ON_ONE,
                'title' => mb_substr($title, 0, 120), 'agenda' => $agenda, 'starts_at' => $starts->utc(), 'ends_at' => $starts->utc()->addMinutes($minutes),
            ]);
            $session->participants()->create(['user_id' => $host->id, 'role' => VideoSessionParticipant::HOST]);
            $session->participants()->create(['user_id' => $guest->id, 'role' => VideoSessionParticipant::GUEST]);

            return $session;
        });

        Notification::send($this->people($session), new SessionBooked($session, SessionBooked::BOOKED));

        return $session;
    }

    /**
     * A pod's weekly call (A13.2): the first member hosts, everyone joins,
     * and it ends on time like every session.
     *
     * @param  non-empty-list<User>  $members
     */
    public function podCall(Pod $pod, array $members, string $title, CarbonImmutable $starts, int $minutes): VideoSession
    {
        $host = $members[0];
        $session = DB::transaction(function () use ($pod, $members, $host, $title, $starts, $minutes): VideoSession {
            $session = VideoSession::query()->create([
                'uuid' => (string) Str::uuid(), 'organisation_id' => $pod->organisation_id, 'pod_id' => $pod->id, 'host_id' => $host->id, 'kind' => VideoSession::POD_CALL,
                'title' => mb_substr($title, 0, 120), 'agenda' => null, 'starts_at' => $starts->utc(), 'ends_at' => $starts->utc()->addMinutes($minutes),
            ]);

            foreach ($members as $i => $member) {
                $session->participants()->create(['user_id' => $member->id, 'role' => $i === 0 ? VideoSessionParticipant::HOST : VideoSessionParticipant::GUEST]);
            }

            return $session;
        });

        Notification::send($this->people($session, except: $host->id), new SessionBooked($session, SessionBooked::BOOKED));

        return $session;
    }

    /** A booked session called off by the booking (A10.2a: cancelled or a no-show), with everyone told. */
    public function callOff(VideoSession $session, ?int $except = null): void
    {
        if ($session->status === VideoSession::SCHEDULED || $session->status === VideoSession::LIVE) {
            $session->forceFill(['status' => VideoSession::CANCELLED])->save();
            Notification::send($this->people($session, except: $except), new SessionBooked($session, SessionBooked::CANCELLED));
        }
    }

    /** Whether the host has a session at that time. */
    public function busy(User $host, CarbonImmutable $starts, CarbonImmutable $ends): bool
    {
        return $this->overlaps($host, $starts, $ends);
    }

    /**
     * The host's scheduled and live sessions in a window, loaded once so a
     * caller checking many times (booking slots) doesn't query per time.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}> start and end
     */
    public function busyTimes(User $host, CarbonImmutable $from, CarbonImmutable $until): array
    {
        return array_values(VideoSession::query()->where('host_id', $host->id)->whereIn('status', [VideoSession::SCHEDULED, VideoSession::LIVE])
            ->where('starts_at', '<', $until)->where('ends_at', '>', $from)->get(['starts_at', 'ends_at'])
            ->map(static fn (VideoSession $v): array => [$v->starts_at, $v->ends_at])->all());
    }

    /** @return Collection<int, User> */
    private function people(VideoSession $session, ?int $except = null): Collection
    {
        $ids = $session->participants()->when($except !== null, fn ($q) => $q->where('user_id', '!=', $except))->pluck('user_id');

        return User::query()->whereIn('id', $ids)->get();
    }
}
