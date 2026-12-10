<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;

/**
 * Demo data for every role's journey (S23.1), so QA and demos find
 * something real on every screen. Runs after the persona seeders, in story
 * order: the people around the personas, then the association, the
 * brokerage, the agent's month, the candidate's study, the school and its
 * instructor, the mentor, and the provider network. Each part checks for
 * its own data first, so the seeder is safe to run again.
 */
final readonly class DemoJourneys
{
    public function __construct(
        private DemoCast $cast,
        private DemoAssociationActivity $association,
        private DemoAgentMonth $agent,
        private DemoBrokerageActivity $brokerage,
        private DemoCandidateProgress $candidate,
        private DemoTeaching $teaching,
        private DemoProviderNetwork $providers,
        private DemoConversations $conversations,
    ) {}

    public function seed(): void
    {
        $this->cast->seed();
        $this->association->seed();
        $this->agent->seed();
        $this->brokerage->seed();
        $this->candidate->seed();
        $this->teaching->seed();
        $this->providers->seed();
        $this->conversations->seed();
    }

    /**
     * Runs work as if it happened at another time (history in the past),
     * then puts the clock back.
     *
     * @template T
     *
     * @param  callable(): T  $work
     * @return T
     */
    public static function at(CarbonImmutable $when, callable $work): mixed
    {
        Date::setTestNow($when);

        try {
            return $work();
        } finally {
            Date::setTestNow();
        }
    }
}
