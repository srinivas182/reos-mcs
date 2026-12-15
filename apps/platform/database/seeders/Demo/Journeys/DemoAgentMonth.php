<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Deals\Deals;
use App\Leads\FarmUpdates;
use App\Leads\OpenHouses;
use App\Leads\Referrals;
use App\Models\AgentFeedback;
use App\Models\AgentProfile;
use App\Models\Deal;
use App\Models\OpenHouse;
use App\Models\User;
use App\Pods\Pods;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Support\Str;
use Throwable;

/**
 * A realistic month for James Miller and Lone Star Realty's agents (S23.1),
 * as in the agent journey: deals in every stage (one with the option period
 * ending in two days, one inspection date missed, a listing stuck for six
 * weeks), six months of closings for the broker's reports, a past open
 * house with visitors and the next one booked, a referral each way, a farm
 * area, an accountability pod, and feedback from agents he closed with.
 *
 * Safe to run again: skipped once James has deals.
 */
final readonly class DemoAgentMonth
{
    public function __construct(
        private Deals $deals,
        private OpenHouses $openHouses,
        private Referrals $referrals,
        private FarmUpdates $farm,
        private Pods $pods,
    ) {}

    public function seed(): void
    {
        $james = User::query()->where('email', Personas::email('james.miller'))->first();

        if ($james === null || Deal::query()->where('user_id', $james->id)->exists()) {
            return;
        }

        $today = CarbonImmutable::today('America/Chicago');
        $this->activeDeals($james, $today);
        $this->closings($james, $today);
        $this->openHouses($james, $today);
        $this->referrals($james);
        $this->farm->add($james, ['name' => 'Cinco Ranch', 'city' => 'Katy', 'postal_code' => '77494', 'tag' => 'Katy', 'mailing_address' => '23501 Cinco Ranch Blvd, Suite 120, Katy, TX 77494']);
        $this->farm->add($james, ['name' => 'Cypress Creek Lakes', 'city' => 'Cypress', 'postal_code' => '77433', 'tag' => 'Cypress', 'mailing_address' => '23501 Cinco Ranch Blvd, Suite 120, Katy, TX 77494']);
        $this->pod($james, $today);
        $this->feedback($james);
    }

    private function activeDeals(User $james, CarbonImmutable $today): void
    {
        $day = static fn (int $n): string => $today->addDays($n)->toDateString();
        $seller = static fn (string $name, string $email): array => ['name' => $name, 'role' => 'seller', 'email' => $email, 'phone' => null];
        $buyer = static fn (string $name, string $email): array => ['name' => $name, 'role' => 'buyer', 'email' => $email, 'phone' => null];

        // Under contract, option period ends in two days: the deal at risk on the broker's board.
        $this->deals->save($james, ['property' => '2418 Willow Bend Dr', 'city' => 'Katy', 'side' => 'sell', 'stage' => 'under_contract', 'price' => 425000, 'commission' => 12750,
            'parties' => [$seller('Angela Brooks', 'angela.brooks@example.com'), $buyer('Kevin and Sara Lin', 'lin.family@example.com')],
            'dates' => [['kind' => 'option_period', 'label' => null, 'due_on' => $day(2)], ['kind' => 'financing', 'label' => null, 'due_on' => $day(12)],
                ['kind' => 'appraisal', 'label' => null, 'due_on' => $day(9)], ['kind' => 'closing', 'label' => null, 'due_on' => $day(28)]]]);

        // Buying side: inspection was due yesterday and isn't marked done.
        $this->deals->save($james, ['property' => '5520 Heron Lake Ln', 'city' => 'Houston', 'side' => 'buy', 'stage' => 'under_contract', 'price' => 512000, 'commission' => 15360,
            'parties' => [$buyer('Priya Shah', 'priya.shah@example.com')],
            'dates' => [['kind' => 'inspection', 'label' => null, 'due_on' => $day(-1)], ['kind' => 'survey', 'label' => null, 'due_on' => $day(6)], ['kind' => 'closing', 'label' => null, 'due_on' => $day(35)]]]);

        // A listing that hasn't moved in six weeks.
        $stuck = $this->deals->save($james, ['property' => '1107 Cypress Glen Ct', 'city' => 'Katy', 'side' => 'sell', 'stage' => 'active', 'price' => 389000, 'commission' => 11670,
            'parties' => [$seller('Mike Johnson', 'mike.johnson@example.com')]]);
        $stuck->forceFill(['created_at' => $today->subDays(44), 'updated_at' => $today->subDays(41)])->saveQuietly();

        // A buyer just starting out.
        $this->deals->save($james, ['property' => 'Buyer search: Katy, under $450k', 'city' => 'Katy', 'side' => 'buy', 'stage' => 'active', 'price' => 450000, 'commission' => 13500,
            'parties' => [$buyer('David Chen', 'david.chen@example.com')]]);
    }

    /** Six months of closings across Lone Star Realty, for the broker's reports and James's history. */
    private function closings(User $james, CarbonImmutable $today): void
    {
        $agents = [
            'James Miller' => $james, 'Elena Torres' => DemoCast::user('Elena Torres'), 'Marcus Bell' => DemoCast::user('Marcus Bell'),
            'Grace Kim' => DemoCast::user('Grace Kim'), 'Omar Haddad' => DemoCast::user('Omar Haddad'),
        ];
        $closed = [
            ['James Miller', '1214 Briar Hollow Ln', 'Katy', 'sell', 365000, 3], ['James Miller', '88 Meadow Rue Ct', 'Katy', 'buy', 298000, 5],
            ['James Miller', '402 Sandpiper Way', 'Cypress', 'buy', 441000, 78], ['James Miller', '9 Laurel Oak Dr', 'Houston', 'sell', 525000, 120],
            ['Elena Torres', '3310 Kirby Dr #12', 'Houston', 'buy', 610000, 14], ['Elena Torres', '77 Wildflower Bend', 'Katy', 'sell', 389000, 46], ['Elena Torres', '1520 Spring Creek Dr', 'Cypress', 'sell', 472000, 101],
            ['Marcus Bell', '615 Pin Oak St', 'Katy', 'buy', 279000, 22], ['Marcus Bell', '2702 Bayou Bend', 'Houston', 'sell', 735000, 133],
            ['Grace Kim', '14 Cottonwood Pl', 'Sugar Land', 'buy', 356000, 61], ['Omar Haddad', '5011 Laurel Glen', 'Katy', 'sell', 318000, 159],
        ];

        foreach ($closed as [$who, $property, $city, $side, $price, $daysAgo]) {
            $agent = $agents[$who];

            if (! $agent instanceof User) {
                continue;
            }

            $at = $today->subDays($daysAgo)->setTime(15, 0);
            $deal = $this->deals->save($agent, ['property' => $property, 'city' => $city, 'side' => $side, 'stage' => 'closed', 'price' => $price, 'commission' => (int) round($price * 0.03)]);
            $deal->forceFill(['closed_at' => $at->utc(), 'created_at' => $at->subDays(40)->utc(), 'updated_at' => $at->utc()])->saveQuietly();
        }
    }

    private function openHouses(User $james, CarbonImmutable $today): void
    {
        $sunday = $today->previous(CarbonImmutable::SUNDAY);
        $past = $this->openHouses->start($james, '803 Magnolia Trace', 'Katy', $sunday->setTime(13, 0)->utc(), $sunday->setTime(16, 0)->utc());
        $house = OpenHouse::query()->where('uuid', $past['id'])->firstOrFail();
        $visitors = [
            ['Rosa Delgado', 'rosa.delgado@example.com', '(281) 555-0142', false, true, 'now'], ['Tom and Kelly Avery', 'avery.family@example.com', '(832) 555-0178', false, false, '3_months'],
            ['Brian Okafor', 'brian.okafor@example.com', null, true, true, 'now'], ['Hannah Liu', 'hannah.liu@example.com', '(713) 555-0110', false, false, '6_months'],
            ['Neighbor (just looking)', null, null, false, false, 'just_looking'],
        ];

        foreach ($visitors as $i => [$name, $email, $phone, $hasAgent, $pre, $timeline]) {
            DemoJourneys::at($sunday->setTime(13, 10 + $i * 25)->utc(), fn () => $this->openHouses->signIn($house, [
                'name' => $name, 'email' => $email, 'phone' => $phone, 'has_agent' => $hasAgent, 'pre_approved' => $pre, 'timeline' => $timeline, 'consent' => $email !== null,
            ]));
        }

        // The same time as the open house the MLS lists for it (SimulatedMls: in three days, 1 to 4 PM),
        // so My listings and Open houses agree (S23.5 B083).
        $day = $today->addDays(3);
        $this->openHouses->start($james, '2418 Willow Bend Dr', 'Katy', $day->setTime(13, 0)->utc(), $day->setTime(16, 0)->utc());
    }

    private function referrals(User $james): void
    {
        // James refers a client moving to Austin.
        $this->referrals->send($james, ['to_name' => 'Sarah Nguyen', 'to_email' => 'sarah.nguyen@austinhomes.example', 'to_brokerage' => 'Austin Hill Country Realty',
            'client_name' => 'The Garcia family', 'client_email' => 'garcia.family@example.com', 'client_phone' => '(281) 555-0199', 'kind' => 'buyer', 'area' => 'Austin, Round Rock',
            'note' => 'Relocating for work in March. Pre-approved up to $600k, want good schools.', 'fee_percent' => 25]);

        // And gets one from a Bayou Realty agent: waiting for his answer.
        $luis = DemoCast::user('Luis Romero');

        if ($luis !== null) {
            $this->referrals->send($luis, ['to_name' => 'James Miller', 'to_email' => (string) $james->email, 'to_brokerage' => 'Lone Star Realty',
                'client_name' => 'Monica Reyes', 'client_email' => 'monica.reyes@example.com', 'client_phone' => '(713) 555-0161', 'kind' => 'seller', 'area' => 'Katy',
                'note' => 'Selling her Katy home to move closer to family in Houston. Wants to list in January.', 'fee_percent' => 25]);
        }
    }

    /** James and two Lone Star agents with the same goal, matched into a pod a week ago. */
    private function pod(User $james, CarbonImmutable $today): void
    {
        $goal = AgentProfile::query()->where('user_id', $james->id)->value('goal') ?? 'grow';
        $agents = array_filter([$james, DemoCast::user('Elena Torres'), DemoCast::user('Omar Haddad')]);

        try {
            DemoJourneys::at($today->subDays(12)->setTime(9, 0)->utc(), function () use ($agents, $goal): void {
                foreach ($agents as $agent) {
                    AgentProfile::query()->updateOrCreate(['user_id' => $agent->id], ['goal' => $goal]);
                    $this->pods->join($agent);
                }
            });
            DemoJourneys::at($today->subDays(5)->setTime(9, 0)->utc(), fn () => $this->pods->run());
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Agents James closed with said how it went (the agent journey's feedback screen). */
    private function feedback(User $james): void
    {
        $deals = Deal::query()->where('user_id', $james->id)->where('stage', 'closed')->orderByDesc('closed_at')->limit(2)->get();

        foreach ([['Elena Torres', 5, 5, 5, 'Quick to answer and kept the option period on track. Would gladly do another deal with James.'],
            ['Marcus Bell', 4, 5, 5, 'Clear paperwork and on time for every deadline. A little slow on texts over the weekend.']] as $i => [$name, $c, $r, $p, $comment]) {
            $rater = DemoCast::user($name);
            $deal = $deals[$i] ?? null;

            if ($rater === null || $deal === null) {
                continue;
            }

            AgentFeedback::query()->create(['uuid' => (string) Str::uuid7(), 'deal_id' => $deal->id, 'rater_id' => $rater->id, 'ratee_id' => $james->id,
                'communication' => $c, 'responsiveness' => $r, 'professionalism' => $p, 'comment' => $comment]);
        }
    }
}
