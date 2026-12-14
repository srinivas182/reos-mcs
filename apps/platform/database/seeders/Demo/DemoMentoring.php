<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Mentoring\MentorProgram;
use App\Models\MentorAssignment;
use App\Models\Organisation;
use App\Models\User;
use App\Sessions\SessionBookings;
use App\Tenancy\Tenancy;

/**
 * Lone Star Realty's mentor program (A13.1a): Dana Brooks mentors first
 * deals and contracts, $40 / $75 a session or reward points, up to five
 * mentees, and is James Miller's assigned mentor (free to him), as in the
 * Broker and Team Leader Journey ("Adds Sarah Kim and Dana Brooks as
 * mentors").
 */
final readonly class DemoMentoring
{
    public function __construct(private MentorProgram $program, private SessionBookings $bookings, private Tenancy $tenancy) {}

    public function seed(): void
    {
        $lone = Organisation::query()->where('name', 'Lone Star Realty')->first();
        $linda = User::query()->where('email', 'linda.park@'.Personas::DOMAIN)->first();
        $dana = User::query()->where('email', 'dana.brooks@'.Personas::DOMAIN)->first();
        $james = User::query()->where('email', 'james.miller@'.Personas::DOMAIN)->first();

        if ($lone === null || $linda === null || $dana === null || $james === null || MentorAssignment::query()->where('organisation_id', $lone->id)->exists()) {
            return;
        }

        // Included for Lone Star agents (S23.4, B036): the mentor card and the booking page both say free.
        $this->program->save($lone, $dana, ['topics' => ['first_deals', 'contracts', 'listings'], 'price_30_cents' => 0, 'price_60_cents' => 0, 'points' => true, 'max_mentees' => 5, 'who' => 'everyone'], $linda);
        $this->program->assign($lone, $james, $dana, $linda);
        // Weekly hours, so there are free times to book (B018, B036).
        $this->tenancy->run($lone->id, fn () => $this->bookings->saveOffer($dana, self::offer('Broker associate at Lone Star Realty. I help new agents with their first listings, contracts and buyer consultations.', ['first_deals', 'contracts', 'listings'], 0, 0)));
    }

    /**
     * Weekday hours in Texas time, for a demo instructor or mentor.
     *
     * @param  list<string>  $topics
     * @return array{bio: string, languages: list<'en'|'es'>, topics: list<string>, hours: array<string, list<array{0: string, 1: string}>>, timezone: string, price_30_cents: int, price_60_cents: int, active: bool}
     */
    public static function offer(string $bio, array $topics, int $price30, int $price60): array
    {
        $day = [['09:00', '12:00'], ['13:00', '17:00']];

        return ['bio' => $bio, 'languages' => ['en', 'es'], 'topics' => $topics, 'hours' => ['mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $day], 'timezone' => 'America/Chicago', 'price_30_cents' => $price30, 'price_60_cents' => $price60, 'active' => true];
    }
}
