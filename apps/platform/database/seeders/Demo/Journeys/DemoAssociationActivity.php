<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Associations\AssociationActivities;
use App\Associations\AssociationMembers;
use App\Associations\SimulatedMembershipFeed;
use App\Billing\Ledger\SponsorPools;
use App\Billing\SponsorCodes;
use App\Models\AssociationEvent;
use App\Models\AssociationEventRegistration;
use App\Models\AssociationProgram;
use App\Models\AssociationProgramEnrolment;
use App\Models\CeCompletion;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;

/**
 * Texas REALTORS® on the demo (S23.1), as in the association journey:
 * members synced from the membership simulator (the personas and the cast
 * linked, others not signed in yet), three events (a CE class held last
 * month with attendance, so the hours are in members' CE wallets; a free
 * webinar next week; a paid CE class next month), two programs with members
 * enrolled, and a sponsor pool with a code for pre-license candidates.
 *
 * Safe to run again: skipped once the association has events.
 */
final readonly class DemoAssociationActivity
{
    public function __construct(
        private AssociationMembers $members,
        private AssociationActivities $activities,
        private SponsorPools $pools,
        private SponsorCodes $codes,
    ) {}

    public function seed(): void
    {
        $association = DemoCast::org('Texas REALTORS®');
        $karen = User::query()->where('email', Personas::email('karen.webb'))->first();

        if ($association === null || $karen === null || AssociationEvent::query()->where('organisation_id', $association->id)->exists()) {
            return;
        }

        // Members from the membership simulator: links everyone whose email matches.
        $this->members->sync($association, $karen, new SimulatedMembershipFeed);

        $chicago = CarbonImmutable::now('America/Chicago');
        $members = array_values(array_filter([
            User::query()->where('email', Personas::email('james.miller'))->first(),
            User::query()->where('email', Personas::email('dana.brooks'))->first(),
            DemoCast::user('Marcus Bell'), DemoCast::user('Elena Torres'), DemoCast::user('Grace Kim'), DemoCast::user('Omar Haddad'),
        ]));

        // Held last month: Legal Update I, attendance taken, CE issued.
        $held = $this->activities->schedule($association, $karen, [
            'title' => 'Legal Update I: Laws, Rules and Forms', 'about' => 'The required 4-hour TREC Legal Update I, with this year\'s rule changes and form updates. Counts toward your renewal.',
            'format' => 'online', 'starts_at' => $chicago->subDays(26)->setTime(9, 0)->utc(), 'minutes' => 240, 'place' => null, 'join_url' => 'https://realpod.app/classes',
            'capacity' => 300, 'ce_course_number' => 'TREC-LU1-2026', 'ce_hours' => 4.0, 'ce_course_code' => 'legal_update_1',
        ]);

        // Members who already have Legal Update I this cycle don't sign up again, so it's in a wallet once (S23.5 B084).
        $due = array_values(array_filter($members, static fn (User $u): bool => ! CeCompletion::query()->where('user_id', $u->id)->where('course_code', 'legal_update_1')->exists()));

        foreach ($due as $member) {
            AssociationEventRegistration::query()->create(['organisation_id' => $association->id, 'association_event_id' => $held->id, 'user_id' => $member->id, 'status' => 'going']);
        }

        // All but Omar came; he is the one who's now overdue.
        $came = array_map(static fn (User $u): int => $u->id, array_filter($due, static fn (User $u): bool => $u->name !== 'Omar Haddad'));
        $this->activities->attendance($association, $karen, $held->uuid, array_values($came));

        // Next week: a free webinar. In a month: a paid CE class for members and the public.
        $webinar = $this->activities->schedule($association, $karen, [
            'title' => 'Market outlook 2027: Houston and Central Texas', 'about' => 'Our chief economist on prices, inventory and rates for the year ahead, with time for questions.',
            'format' => 'online', 'starts_at' => $chicago->addDays(6)->setTime(12, 0)->utc(), 'minutes' => 60, 'place' => null, 'join_url' => 'https://realpod.app/classes',
            'capacity' => 500, 'ce_course_number' => null, 'ce_hours' => null, 'ce_course_code' => null,
        ]);
        $this->activities->schedule($association, $karen, [
            'title' => 'Contracts in practice: TREC One to Four', 'about' => 'Three CE hours on the One to Four Family Residential Contract: option periods, financing and the addenda agents get wrong.',
            'format' => 'in_person', 'starts_at' => $chicago->addDays(33)->setTime(9, 0)->utc(), 'minutes' => 180, 'place' => 'Texas REALTORS®, 1115 San Jacinto Blvd, Austin, TX',
            'join_url' => null, 'capacity' => 80, 'ce_course_number' => 'TREC-CON-3301', 'ce_hours' => 3.0, 'ce_course_code' => 'contracts',
            'member_price_cents' => 0, 'public_price_cents' => 4900,
        ]);

        foreach (array_slice($members, 0, 4) as $member) {
            AssociationEventRegistration::query()->create(['organisation_id' => $association->id, 'association_event_id' => $webinar->id, 'user_id' => $member->id, 'status' => 'going']);
        }

        // Programs: new members, and a broker leadership series.
        $launch = $this->activities->createProgram($association, $karen, [
            'title' => 'New member launch', 'about' => 'Your first 90 days: a mentor match, a CE plan and four short live sessions with experienced members.',
            'audience' => 'new_agents', 'starts_on' => $chicago->subDays(20)->toDateString(), 'ends_on' => $chicago->addDays(70)->toDateString(), 'capacity' => 50,
        ]);
        $this->activities->createProgram($association, $karen, [
            'title' => 'Broker leadership series', 'about' => 'Monthly roundtables for designated brokers: supervision, risk, recruiting and the TREC rules that changed this year.',
            'audience' => 'brokers', 'starts_on' => $chicago->addDays(10)->toDateString(), 'ends_on' => $chicago->addMonths(6)->toDateString(), 'capacity' => 30,
        ]);
        $program = AssociationProgram::query()->where('uuid', $launch->uuid)->firstOrFail();

        foreach (array_filter([DemoCast::user('Dev Patel'), DemoCast::user('Grace Kim'), User::query()->where('email', Personas::email('james.miller'))->first()]) as $i => $member) {
            AssociationProgramEnrolment::query()->create(['organisation_id' => $association->id, 'association_program_id' => $program->id, 'user_id' => $member->id,
                'status' => 'enrolled', 'completed_at' => $i === 1 ? now()->subDays(3) : null]);
        }

        // Sponsorship: Texas REALTORS® funds AI help for candidates and a code for 25 pre-license seats.
        $this->pools->fund($association, 25000, 40, 'Candidate sponsorship 2026–27 (demo)', $karen);
        $complete = Product::query()->where('key', 'texas-pre-license-complete')->first();

        if ($complete !== null) {
            $this->codes->create($association, $complete, 'TX', 25, 12, $chicago->addMonths(6), $karen);
        }
    }
}
