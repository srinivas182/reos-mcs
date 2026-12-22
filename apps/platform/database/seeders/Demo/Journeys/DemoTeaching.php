<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Ask\InstructorQuestions;
use App\Licences\Ce\CeReporting;
use App\Messaging\Announcements;
use App\Models\AskThread;
use App\Models\CeCompletion;
use App\Models\Course;
use App\Models\InstructorQuestion;
use App\Models\MentorAssignment;
use App\Models\Organisation;
use App\Models\SessionBooking;
use App\Models\User;
use App\Models\VideoSession;
use App\Models\VideoSessionParticipant;
use App\Notifications\MentorAssigned;
use App\Sessions\SessionBookings;
use App\Tenancy\Tenancy;
use App\Video\Classes\LiveClasses;
use App\Video\VideoSessions;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\DemoMentoring;
use Database\Seeders\Demo\Personas;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Texas Realty School and the mentors at work (S23.1), as in the instructor,
 * school and mentor journeys: questions the course couldn't answer waiting
 * for Dr. Rachel Hughes, a live class next week with students registered,
 * past 1-on-1 sessions with ratings and a reply, CE completions of the
 * school's CE course (one report sent to TREC with a rejected line, the
 * rest ready), a school announcement, and Dana's past mentoring sessions
 * (one wrap-up still to send).
 *
 * Safe to run again: skipped once Rachel has student questions.
 */
final readonly class DemoTeaching
{
    public function __construct(
        private InstructorQuestions $questions,
        private LiveClasses $classes,
        private CeReporting $ce,
        private Announcements $announcements,
    ) {}

    public function seed(): void
    {
        $rachel = User::query()->where('email', Personas::email('rachel.hughes'))->first();
        $paul = User::query()->where('email', Personas::email('paul.diaz'))->first();
        $sofia = User::query()->where('email', Personas::email('sofia.reyes'))->first();
        $school = DemoCast::org('Texas Realty School');

        if ($rachel === null || $paul === null || $sofia === null || $school === null || InstructorQuestion::query()->exists()) {
            return;
        }

        // The school's TREC details and its authority for RealPod to submit CE (S23.4, B078).
        $school->forceFill(['school_settings' => [...($school->school_settings ?? []),
            'trec_provider_number' => '0187', 'contact_name' => 'Paul Diaz', 'contact_email' => 'paul.diaz@demo.reos.test', 'contact_phone' => '(512) 555-0142',
            'ce_authority' => true, 'ce_authority_by' => 'Paul Diaz', 'ce_authority_at' => CarbonImmutable::now()->subMonths(2)->toIso8601String(),
        ]])->save();

        // Rachel takes 1-on-1 bookings (S23.4, B018): listed under Instructors with free times.
        app(Tenancy::class)->run($school->id, static fn () => app(SessionBookings::class)->saveOffer($rachel, DemoMentoring::offer(
            'Licensed Texas broker and TREC-approved instructor. I help candidates with agency, contracts and the math on the state exam.', ['Agency', 'Contracts', 'Exam math'], 3500, 6000,
        )));

        $today = CarbonImmutable::now('America/Chicago');
        $jordan = DemoCast::user('Jordan Lee', DemoCast::LEARNER_DOMAIN);
        $camila = DemoCast::user('Camila Ortiz', DemoCast::LEARNER_DOMAIN);

        // Questions the course content couldn't answer.
        foreach (array_filter([
            [$sofia, 'If my buyer\'s option period ends on a Sunday, does it move to Monday?', 2],
            [$jordan, 'Can a sales agent hold earnest money in their own account for a day?', 5],
            [$sofia, 'Does the IABS notice have to be signed, or just given?', 20],
        ], static fn (array $q): bool => $q[0] instanceof User) as [$student, $question, $hoursAgo]) {
            /** @var User $student */
            try {
                DemoJourneys::at($today->subHours($hoursAgo)->utc(), function () use ($student, $question): void {
                    $thread = AskThread::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $student->id, 'title' => Str::limit($question, 60), 'state_code' => 'TX']);
                    $thread->messages()->create(['role' => 'question', 'body' => $question]);
                    $this->questions->send($student, $thread);
                });
            } catch (Throwable $e) {
                report($e);
            }
        }

        // A live class next week for Principles of Real Estate II.
        try {
            $course = Course::query()->where('title', 'Principles of Real Estate II')->firstOrFail();
            $class = $this->classes->schedule($rachel, ['course_id' => $course->id, 'title' => 'Agency review: who you represent and when',
                'agenda' => "Intermediary vs appointed agents\nThe IABS notice in practice\nYour questions", 'starts_at' => $today->addDays(5)->setTime(18, 30), 'minutes' => 60, 'capacity' => 40]);

            foreach (array_filter([$sofia, $jordan, $camila]) as $student) {
                $this->classes->register($student, $class);
            }
        } catch (Throwable $e) {
            report($e);
        }

        $this->sessions($rachel, $today, [[$sofia, 'Contracts practice', 5, 'Patient and clear. The option fee finally makes sense!', ['clear', 'patient']],
            [$jordan, 'Real estate math', 4, 'Good examples. I wish we had a few more minutes.', ['helpful_examples']], [$camila, 'Agency and disclosures', 5, null, ['knowledgeable', 'on_time']]]);

        $dana = User::query()->where('email', Personas::email('dana.brooks'))->first();
        $james = User::query()->where('email', Personas::email('james.miller'))->first();

        if ($dana !== null && $james !== null) {
            $this->sessions($dana, $today, [[$james, 'First listing presentation', 5, 'Dana walked me through my first CMA. Hugely helpful.', ['helpful_examples', 'patient']]], free: true);
            // The booked session with James (S23.5 B093): a booking, so Dana's workspace lists it too.
            $practice = VideoSession::query()->where('host_id', $dana->id)->where('title', 'Listing presentation practice')->first();

            if ($practice !== null) {
                $minutes = (int) $practice->starts_at->diffInMinutes($practice->ends_at);
                SessionBooking::query()->create(['uuid' => (string) Str::uuid(), 'student_id' => $james->id, 'instructor_id' => $dana->id, 'video_session_id' => $practice->id, 'starts_at' => $practice->starts_at->utc(),
                    'ends_at' => $practice->starts_at->addMinutes($minutes)->utc(), 'minutes' => $minutes, 'topic' => $practice->title, 'status' => 'confirmed', 'price_cents' => 0, 'paid_with' => 'free']);
            }

            $omar = DemoCast::user('Omar Haddad');

            if ($omar !== null) {
                // Last week with Omar: the wrap-up is still to send.
                SessionBooking::query()->create(['uuid' => (string) Str::uuid(), 'student_id' => $omar->id, 'instructor_id' => $dana->id, 'video_session_id' => $this->ended($dana, $omar, 'Getting back on track with CE and leads', $today->subDays(4)->setTime(9, 0), 30), 'starts_at' => $today->subDays(4)->setTime(9, 0)->utc(),
                    'ends_at' => $today->subDays(4)->setTime(9, 30)->utc(), 'minutes' => 30, 'topic' => 'Getting back on track with CE and leads', 'status' => 'completed', 'price_cents' => 0, 'paid_with' => 'free']);
            }
        }

        if ($dana !== null) {
            $this->refreshAssignedNotes($dana);
        }

        $this->ceReporting($school, $paul, $today);

        try {
            $this->announcements->send($paul, 'Holiday hours', 'The school office is closed December 24 to 26. Lessons, practice and Ask stay open, and the live classes go ahead as scheduled.', ['roles' => [], 'teams' => [], 'states' => []]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Past 1-on-1s, rated (shown after the day's delay).
     *
     * @param  list<array{0: User|null, 1: string, 2: int, 3: string|null, 4: list<string>}>  $rows
     */
    private function sessions(User $host, CarbonImmutable $today, array $rows, bool $free = false): void
    {
        foreach ($rows as $i => [$student, $topic, $rating, $comment, $tags]) {
            if ($student === null) {
                continue;
            }

            $starts = $today->subDays(9 + $i * 6)->setTime(17, 0);
            SessionBooking::query()->create(['uuid' => (string) Str::uuid(), 'student_id' => $student->id, 'instructor_id' => $host->id, 'video_session_id' => $this->ended($host, $student, $topic, $starts, 30), 'starts_at' => $starts->utc(),
                'ends_at' => $starts->addMinutes(30)->utc(), 'minutes' => 30, 'topic' => $topic, 'status' => 'completed', 'price_cents' => $free ? 0 : 4000, 'paid_with' => $free ? 'free' : 'card',
                'rating' => $rating, 'rating_tags' => $tags, 'rating_comment' => $comment, 'rated_at' => $starts->addHours(2)->utc(),
                'summary' => 'Went through the topic with two worked examples. Next: one practice set before the next session.', 'tasks_sent_at' => $starts->addHours(1)->utc()]);
        }
    }

    /**
     * Dana's mentees were assigned before their sessions were seeded: their
     * "New mentee" notes are written again now that the sessions exist, so
     * they don't suggest a first session (S23.15, B363).
     */
    private function refreshAssignedNotes(User $dana): void
    {
        foreach (MentorAssignment::query()->where('mentor_id', $dana->id)->with(['agent', 'mentor'])->get() as $assignment) {
            foreach ([[$assignment->mentor, true, $assignment->agent], [$assignment->agent, false, $assignment->mentor]] as [$person, $forMentor, $other]) {
                $note = new MentorAssigned($assignment, $forMentor);

                DatabaseNotification::query()->where('notifiable_type', $person->getMorphClass())->where('notifiable_id', $person->id)
                    ->where('type', MentorAssigned::class)->get()
                    ->filter(static fn (DatabaseNotification $n): bool => str_contains((string) json_encode($n->data), (string) $other->name))
                    ->each(static fn (DatabaseNotification $n) => $n->forceFill(['data' => $note->toDatabase($person)])->save());
            }
        }
    }

    /** The ended session behind a done 1-on-1, so both people's Sessions list it under Past (S23.15, B364). */
    private function ended(User $host, User $guest, string $title, CarbonImmutable $starts, int $minutes): int
    {
        $session = VideoSession::query()->create([
            'uuid' => (string) Str::uuid(), 'organisation_id' => app(VideoSessions::class)->hostOrganisation($host)?->id, 'host_id' => $host->id, 'kind' => VideoSession::ONE_ON_ONE,
            'title' => $title, 'starts_at' => $starts->utc(), 'ends_at' => $starts->utc()->addMinutes($minutes), 'status' => VideoSession::ENDED, 'started_at' => $starts->utc(), 'ended_at' => $starts->utc()->addMinutes($minutes),
        ]);
        $session->participants()->create(['user_id' => $host->id, 'role' => VideoSessionParticipant::HOST, 'first_joined_at' => $starts->utc(), 'joins' => 1, 'seconds_present' => $minutes * 60]);
        $session->participants()->create(['user_id' => $guest->id, 'role' => VideoSessionParticipant::GUEST, 'first_joined_at' => $starts->utc()->addMinute(), 'joins' => 1, 'seconds_present' => ($minutes - 1) * 60]);

        return $session->id;
    }

    /** The school's CE course, completed by Lone Star agents: one report sent (a line rejected), newer completions ready. */
    private function ceReporting(Organisation $school, User $paul, CarbonImmutable $today): void
    {
        $course = Course::query()->where('organisation_id', $school->id)->where('title', 'Contracts for new agents')->first();

        if ($course === null) {
            return;
        }

        $done = static fn (User $u, int $daysAgo): CeCompletion => CeCompletion::query()->create(['user_id' => $u->id, 'state_code' => 'TX', 'title' => $course->title, 'course_id' => $course->id,
            // The course's own hours, as on its approval and in Learn (S23.5 B084).
            'course_code' => 'contracts', 'hours' => $course->hours ?? '4.0', 'provider' => 'Texas Realty School', 'source' => 'reos', 'completed_on' => $today->subDays($daysAgo)->toDateString()]);
        $earlier = [];

        foreach (['Elena Torres' => 34, 'Marcus Bell' => 31, 'Grace Kim' => 29] as $name => $daysAgo) {
            $agent = DemoCast::user($name);

            if ($agent !== null) {
                $earlier[] = $done($agent, $daysAgo);
            }
        }

        foreach (['Dev Patel' => 6, 'Omar Haddad' => 3] as $name => $daysAgo) {
            $agent = DemoCast::user($name);

            if ($agent !== null) {
                $done($agent, $daysAgo);
            }
        }

        try {
            $report = $this->ce->create($school, $paul, $today->subDays(40)->toDateString(), $today->subDays(20)->toDateString(), 'file');
            $this->ce->confirm($report, 'TREC-UPL-'.$today->subDays(19)->format('Ymd'), $paul);

            if (isset($earlier[1])) {
                $this->ce->reject($report->refresh(), $earlier[1]->id, true, 'License number doesn\'t match TREC\'s record for this name.', $paul);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
