<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Beta\ProblemReports;
use App\Messaging\Announcements;
use App\Messaging\Conversations;
use App\Models\Announcement;
use App\Models\ProblemReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Throwable;

/**
 * Conversations beyond Lone Star Realty (S23.1), so every role's Messages
 * has someone to talk to: Sofia with her instructor, James with Ana (his
 * lender), Paul with Rachel about the live class; an announcement from
 * Texas REALTORS® to its members; and two beta reports for RealPod HQ's fix
 * list, one triaged.
 *
 * Safe to run again: skipped once Texas REALTORS® has an announcement.
 */
final readonly class DemoConversations
{
    public function __construct(
        private Conversations $conversations,
        private Announcements $announcements,
        private ProblemReports $reports,
    ) {}

    public function seed(): void
    {
        $association = DemoCast::org('Texas REALTORS®');
        $karen = User::query()->where('email', Personas::email('karen.webb'))->first();

        if ($association === null || $karen === null || Announcement::query()->where('organisation_id', $association->id)->exists()) {
            return;
        }

        $sofia = User::query()->where('email', Personas::email('sofia.reyes'))->first();
        $rachel = User::query()->where('email', Personas::email('rachel.hughes'))->first();
        $james = User::query()->where('email', Personas::email('james.miller'))->first();
        $ana = User::query()->where('email', Personas::email('ana.ruiz'))->first();
        $paul = User::query()->where('email', Personas::email('paul.diaz'))->first();
        $ops = User::query()->where('email', Personas::email('ops'))->first();
        $today = CarbonImmutable::now('America/Chicago');

        $this->talk($sofia, $rachel, $today->subDays(2), [
            [0, 'Hi Dr. Hughes, I scored 83% on my first full simulation! The Texas portion is still my weak spot. Any tips before Saturday?'],
            [1, 'Congratulations, Sofia, that\'s a big jump. Bring your three hardest Texas questions on Saturday and we\'ll go through why each answer is right.'],
            [0, 'Will do. Thank you!'],
        ]);
        $this->talk($ana, $james, $today->subDays(1), [
            [0, 'Hi James, the Lins\' appraisal is ordered for Thursday. I\'ll send the report the moment it\'s in.'],
            [1, 'Perfect, thanks Ana. Option period ends Saturday, so Thursday works.'],
        ]);
        $this->talk($paul, $rachel, $today->subHours(6), [
            [0, 'Rachel, 3 students registered for next week\'s agency review so far. Do you want me to send a reminder to the rest of the class?'],
            [1, 'Yes please, Paul. And can you check the CE line TREC sent back for Marcus Bell?'],
        ]);

        try {
            $this->announcements->send($karen, 'Legal Update I: hours are in your CE wallet', 'Thank you to everyone who joined Legal Update I last month. Your 4 hours are already in your RealPod CE wallet. Next up: Contracts in practice, in person in Austin. Members attend free.', ['roles' => [], 'teams' => [], 'states' => []]);
        } catch (Throwable $e) {
            report($e);
        }

        if ($james !== null && $sofia !== null && $ops !== null && ! ProblemReport::query()->exists()) {
            $this->reports->submit($james, 'web', 'hard', 'On Open houses, I wasn\'t sure whether visitors need my link or the QR code. A line saying "either works" would help.', ['url' => '/open-houses'], null);
            $report = $this->reports->submit($sofia, 'app', 'broken', 'The flashcards jumped back to the first card when I turned my phone sideways.', ['url' => '/practice/flashcards', 'app_version' => '6.1.0'], null);
            $this->reports->triage($report, ['severity' => 'major', 'status' => 'triaged', 'ease_of_use' => false, 'duplicate_of' => null, 'assignee_id' => null, 'issue_url' => null,
                'triage_note' => 'Reproduced on Android 15. The card index resets on rotation.'], $ops);
        }
    }

    /**
     * A conversation between two people, oldest message first.
     *
     * @param  list<array{0: int, 1: string}>  $lines  who (0 = first person, 1 = second) and what
     */
    private function talk(?User $a, ?User $b, CarbonImmutable $at, array $lines): void
    {
        if ($a === null || $b === null || $lines === []) {
            return;
        }

        try {
            $people = [$a, $b];
            [$first, $text] = $lines[0];
            $conversation = DemoJourneys::at($at->utc(), fn () => $this->conversations->start($people[$first], [$people[1 - $first]->id], $text));

            foreach (array_slice($lines, 1) as $i => [$who, $body]) {
                DemoJourneys::at($at->addMinutes(($i + 1) * 17)->utc(), fn () => $this->conversations->post($people[$who], $conversation, $body));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
