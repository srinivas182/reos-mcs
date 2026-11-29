<?php

declare(strict_types=1);

namespace App\Teaching;

use App\Models\SessionBooking;
use App\Models\User;
use App\Notifications\ReviewReplied;
use App\Services\Audit\AuditLogger;
use App\Sessions\SessionBookings;
use App\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Reviews of an instructor's or mentor's sessions, with replies (A18.3, ADR 0091).
 *
 * Only ratings that count are shown: at least 24 hours old and not waiting
 * for, or hidden by, the brokerage's review (SessionBookings::published).
 * The instructor replies once and can edit the reply; the student is told.
 *
 * @phpstan-type ReviewRow array{uuid: string, student: string, rating: int, tags: list<string>, comment: string|null, topic: string, rated_at: string|null, reply: string|null, replied_at: string|null}
 */
final readonly class SessionReviews
{
    public function __construct(private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return array{average: float|null, count: int, stars: array<int, int>, reviews: list<ReviewRow>} */
    public function for(User $instructor): array
    {
        $rows = SessionBookings::published(SessionBooking::query()->where('instructor_id', $instructor->id))->with('student:id,name')->latest('rated_at')->limit(200)->get();
        $stars = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($rows as $row) {
            $stars[(int) $row->rating] = ($stars[(int) $row->rating] ?? 0) + 1;
        }

        return [
            'average' => $rows->isEmpty() ? null : round((float) $rows->avg('rating'), 1),
            'count' => $rows->count(),
            'stars' => $stars,
            'reviews' => array_values($rows->map(self::row(...))->all()),
        ];
    }

    /**
     * @return ReviewRow
     *
     * @throws ValidationException
     */
    public function reply(User $instructor, string $uuid, string $text): array
    {
        $booking = SessionBookings::published(SessionBooking::query()->where('instructor_id', $instructor->id))->where('uuid', $uuid)->first() ?? throw new NotFoundHttpException;
        $text = trim($text);

        if ($text === '') {
            throw ValidationException::withMessages(['reply' => __('teaching.errors.reply')]);
        }

        $before = $booking->reply;
        $booking->forceFill(['reply' => $text, 'replied_at' => now()])->save();
        $this->tenancy->asPlatform(fn () => $this->audit->record('teaching.review_replied', 'session_booking', $booking->uuid, ['edited' => $before !== null], $instructor));

        if ($before === null) {
            $booking->student->notify(new ReviewReplied($instructor->name ?? '', $text));
        }

        return self::row($booking->load('student:id,name'));
    }

    /** @return ReviewRow */
    public static function row(SessionBooking $b): array
    {
        return [
            'uuid' => $b->uuid, 'student' => $b->student->name ?? '', 'rating' => (int) $b->rating, 'tags' => $b->rating_tags ?? [], 'comment' => $b->rating_comment,
            'topic' => $b->topic, 'rated_at' => $b->rated_at?->toIso8601String(), 'reply' => $b->reply, 'replied_at' => $b->replied_at?->toIso8601String(),
        ];
    }
}
