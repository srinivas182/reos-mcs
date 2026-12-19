<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Brokerage\BrokerageRules;
use App\Compliance\ComplianceEngine;
use App\Compliance\ComplianceLog;
use App\Licences\Journey\BrokerOffers;
use App\Mentoring\MentorProgram;
use App\Models\AgentPage;
use App\Models\BrokerQuestion;
use App\Models\LicenceJourney;
use App\Models\Organisation;
use App\Models\SocialPost;
use App\Models\User;
use App\Pods\BrokerageChallenges;
use App\Privacy\ConsentMethod;
use App\Privacy\ConsentPurpose;
use App\Services\Privacy\Consents;
use App\VirtualBroker\PolicyKnowledge;
use App\VirtualBroker\VirtualBroker;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Support\Str;
use Throwable;

/**
 * Lone Star Realty from the broker's side (S23.1), as in the broker journey:
 * two posts and an agent page waiting for approval, an agent question the
 * virtual broker sent on, an FAQ and brokerage rules, a compliance log with
 * a month of checks, fixes, approvals and send-backs, a challenge, candidates
 * asking for offers (Sofia among them) with one offer made, agents at Bayou
 * Realty open to a move, and Dana's second mentee.
 *
 * Safe to run again: skipped once Lone Star has brokerage rules.
 */
final readonly class DemoBrokerageActivity
{
    public function __construct(
        private VirtualBroker $virtualBroker,
        private PolicyKnowledge $knowledge,
        private BrokerageRules $rules,
        private ComplianceEngine $engine,
        private ComplianceLog $log,
        private BrokerageChallenges $challenges,
        private BrokerOffers $offers,
        private Consents $consents,
        private MentorProgram $mentors,
    ) {}

    public function seed(): void
    {
        $lone = DemoCast::org('Lone Star Realty');
        $linda = User::query()->where('email', Personas::email('linda.park'))->first();
        $james = User::query()->where('email', Personas::email('james.miller'))->first();

        if ($lone === null || $linda === null || $james === null || $this->rules->list($lone) !== []) {
            return;
        }

        $today = CarbonImmutable::now('America/Chicago');

        // The brokerage's agents have used RealPod lately, so they aren't all
        // "not active yet" on Agents and deals (S23.8, B219). Omar stays quiet.
        // Dana mentors every day (S23.13, B219).
        foreach (['Dana Brooks' => 0, 'Elena Torres' => 1, 'Grace Kim' => 2, 'Dev Patel' => 3, 'Marcus Bell' => 4] as $name => $daysAgo) {
            DemoCast::user($name)?->forceFill(['last_active_at' => $today->subDays($daysAgo)->setTime(10, 0)->utc()])->saveQuietly();
        }
        // James used RealPod yesterday, so Dana doesn't see him as quiet (S23.12, B260).
        $james->forceFill(['last_active_at' => $today->subDay()->setTime(18, 0)->utc()])->saveQuietly();

        // The brokerage pays for seats, as its plan shows, so setup has that step done (S23.8, B214).
        $limits = is_array($lone->limits) ? $lone->limits : [];
        $lone->forceFill(['limits' => [...$limits, 'payer' => $limits['payer'] ?? 'organisation', 'credits_pooled' => $limits['credits_pooled'] ?? true]])->save();

        // Brokerage rules, checked against TREC as they're written.
        foreach ([
            ['Open houses', 'Two agents at every open house in a vacant home, and the IABS notice printed at the door.'],
            ['Commission', 'Agents never quote a commission as standard or set by law. Discuss it as negotiable, in writing.'],
            ['Advertising', 'Every ad shows Lone Star Realty as large as the agent\'s name, with the IABS and Consumer Protection Notice links.'],
        ] as [$topic, $text]) {
            $this->rules->add($lone, $linda, $topic, $text);
        }

        // FAQ the virtual broker answers from.
        foreach ([
            ['Who pays for the lockbox?', 'The brokerage supplies lockboxes. Check one out from the Katy office and return it within seven days of the listing ending.'],
            ['Can I put my own logo on yard signs?', 'Yes, next to the Lone Star Realty logo and no larger than it. Order signs through the office so the broker\'s name and phone are on them.'],
            ['How fast must I hand in signed contracts?', 'Upload every signed contract and addendum to the transaction tool within two business days of signing.'],
            ['Can I represent both buyer and seller?', 'Only as an intermediary with written consent from both parties, using the TREC intermediary notice. Ask Linda before you agree to it.'],
        ] as [$q, $a]) {
            $this->knowledge->addFaq($lone, $q, $a, null);
        }

        $this->approvals($james, $today);
        $this->questions($james);
        $this->complianceLog($lone, $linda, $today);

        try {
            $this->challenges->create($linda, 'December conversations', 'conversations', $today->subDays(5)->toDateString(), $today->addDays(20)->toDateString());
        } catch (Throwable $e) {
            report($e);
        }

        $this->recruiting($linda, $today);

        // Dana mentors Omar too: overdue on CE and quiet lately.
        $dana = User::query()->where('email', Personas::email('dana.brooks'))->first();
        $omar = DemoCast::user('Omar Haddad');

        if ($dana !== null && $omar !== null) {
            try {
                $this->mentors->assign($lone, $omar, $dana, $linda);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    private function approvals(User $james, CarbonImmutable $today): void
    {
        $dev = DemoCast::user('Dev Patel');
        $grace = DemoCast::user('Grace Kim');

        foreach (array_filter([
            [$dev, 'Just listed in Cinco Ranch! 4 beds, 3 baths, pool, walk to the park. Open house Saturday 12–3. Call me to see it first.', 3],
            [$grace, 'Thinking of selling in 2027? Katy prices are up 4% this year. I\'ll send you a free home value report this week.', 26],
        ], static fn (array $p): bool => $p[0] instanceof User) as [$agent, $body, $hoursAgo]) {
            /** @var User $agent */
            SocialPost::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $agent->id, 'body' => $body, 'media' => [],
                'attribution' => $agent->name.' · Lone Star Realty', 'status' => 'approval', 'approval_requested_at' => $today->subHours($hoursAgo)->utc()]);
        }

        if ($dev !== null) {
            AgentPage::query()->updateOrCreate(['user_id' => $dev->id], ['handle' => 'dev-patel', 'published' => false,
                'bio' => 'New to real estate, not to Katy: I grew up here. First-time buyers and young families.', 'areas' => ['Katy', 'Fulshear']])
                ->forceFill(['approval_requested_at' => $today->subHours(5)->utc()])->save();
        }

        // One James posted last week, already approved.
        SocialPost::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $james->id, 'body' => 'Under contract in 9 days! Congratulations to the sellers of 2418 Willow Bend Dr.',
            'media' => [], 'attribution' => 'James Miller · Lone Star Realty', 'status' => 'published', 'published_at' => $today->subDays(6)->utc()]);
    }

    private function questions(User $james): void
    {
        foreach (['Can I pay a referral fee to my cousin? She isn\'t licensed.', 'My buyer wants to waive the option period to win the offer. Do I need anything signed?'] as $question) {
            try {
                $row = $this->virtualBroker->ask($james, $question, null);

                if ($row->status !== BrokerQuestion::WAITING) {
                    $this->virtualBroker->escalate($row, 'asked');
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /** A month of the log: checks, a block and fix, approvals and a send-back, on posts, pages and email. */
    private function complianceLog(Organisation $lone, User $linda, CarbonImmutable $today): void
    {
        $people = array_filter(['James Miller' => User::query()->where('email', Personas::email('james.miller'))->first(),
            'Grace Kim' => DemoCast::user('Grace Kim'), 'Dev Patel' => DemoCast::user('Dev Patel'), 'Elena Torres' => DemoCast::user('Elena Torres')]);
        $entries = [
            ['James Miller', 'post', 'checked', 'Just closed in Cypress! Thank you to the Okafor family for trusting me.', 27],
            ['Dev Patel', 'post', 'blocked', 'Best agent in Texas, guaranteed lowest commission in Katy!', 21],
            ['Dev Patel', 'post', 'fixed', 'Ready to help you buy in Katy. Let\'s talk about what you need.', 21],
            ['Grace Kim', 'page', 'sent_to_broker', 'Katy homes, first-time buyers, Spanish spoken.', 18],
            ['Grace Kim', 'page', 'approved', null, 17],
            ['Elena Torres', 'email', 'checked', 'Your November market update for Cross Creek Ranch.', 12],
            ['Dev Patel', 'post', 'sent_back', null, 9],
            ['James Miller', 'post', 'checked', 'Under contract in 9 days! Congratulations to the sellers of 2418 Willow Bend Dr.', 6],
        ];

        foreach ($entries as [$who, $channel, $action, $text, $daysAgo]) {
            $agent = $people[$who] ?? null;

            if (! $agent instanceof User) {
                continue;
            }

            DemoJourneys::at($today->subDays($daysAgo)->setTime(10, 15)->utc(), function () use ($agent, $channel, $action, $text, $linda): void {
                $issues = $text === null ? [] : $this->engine->check($agent, ['channel' => $channel, 'text' => $text, 'attribution' => $agent->name.' · Lone Star Realty'])['issues'];
                $byBroker = in_array($action, ['approved', 'sent_back'], true);
                $this->log->record($agent, $channel, $action, $issues, $byBroker ? $linda : $agent, null, null, $action === 'sent_back' ? 'Add the IABS link and the brokerage name.' : null);
            });
        }
    }

    private function recruiting(User $linda, CarbonImmutable $today): void
    {
        $sofia = User::query()->where('email', Personas::email('sofia.reyes'))->first();
        $candidates = array_filter([[$sofia, 'Katy'], [DemoCast::user('Jordan Lee', DemoCast::LEARNER_DOMAIN), 'Houston'], [DemoCast::user('Camila Ortiz', DemoCast::LEARNER_DOMAIN), 'Katy']],
            static fn (array $c): bool => $c[0] instanceof User);

        foreach ($candidates as [$candidate, $city]) {
            /** @var User $candidate */
            LicenceJourney::query()->firstOrCreate(['user_id' => $candidate->id, 'state_code' => 'TX'], ['steps' => [], 'kit' => [], 'attempts' => [], 'weak_topics' => [], 'reminded' => []]);
            $this->offers->optIn($candidate, true, $city);
        }

        $camila = DemoCast::user('Camila Ortiz', DemoCast::LEARNER_DOMAIN);

        if ($camila !== null) {
            try {
                $this->offers->make($this->offers->brokerageOf($linda), $linda, $camila->id, [
                    'office_city' => 'Katy', 'split_percent' => 70, 'monthly_fee_cents' => 0, 'fees' => '$350 per closed deal, capped at $3,500 a year',
                    'training' => 'Weekly contracts class and a first-deal checklist', 'mentoring' => true, 'ai_credits' => 300,
                    'message' => 'Hi Camila, we\'d love to have you at Lone Star Realty in Katy. Dana Brooks would mentor your first deals.',
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        // Agents at Bayou Realty who said they're open to a move.
        foreach (DemoCast::BAYOU as [$name]) {
            $agent = DemoCast::user($name);

            if ($agent !== null && $name !== 'Andre Wallace') {
                $this->consents->grant($agent, ConsentPurpose::Recruiting, ConsentMethod::Web);
            }
        }
    }
}
