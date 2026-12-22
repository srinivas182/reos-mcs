<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Billing\Entitlements;
use App\Billing\EntitlementSource;
use App\Communities\Communities;
use App\Messaging\Conversations;
use App\Models\Conversation;
use App\Models\ProviderCategory;
use App\Models\ProviderLicence;
use App\Models\ProviderProfile;
use App\Models\ProviderRequest;
use App\Models\ProviderReview;
use App\Models\User;
use App\ProviderNetwork\NetworkRules;
use App\ProviderNetwork\ProviderJoining;
use App\ProviderNetwork\ProviderOnboarding;
use App\ProviderNetwork\ProviderPlans;
use App\ProviderNetwork\ProviderProfiles;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ana Ruiz in the provider network (S23.1), as in the provider journey:
 * joined as a loan officer with her NMLS licence checked, serving Katy and
 * Houston on the Pro plan, her profile published, connected with James and
 * Elena (each reviewed her), a request from Grace still waiting, and her
 * community with members, a post and an expert session next week.
 *
 * Safe to run again: skipped once Ana's profile is live.
 */
final readonly class DemoProviderNetwork
{
    public function __construct(
        private ProviderJoining $joining,
        private ProviderOnboarding $onboarding,
        private ProviderProfiles $profiles,
        private Entitlements $entitlements,
        private Communities $communities,
        private ProviderPlans $plans,
    ) {}

    public function seed(): void
    {
        $ana = User::query()->where('email', Personas::email('ana.ruiz'))->first();
        $business = DemoCast::org('Katy Home Loans');

        if ($ana === null || $business === null || ProviderProfile::query()->where('user_id', $ana->id)->where('status', ProviderProfile::LIVE)->exists()) {
            return;
        }

        $today = CarbonImmutable::now('America/Chicago');

        DemoJourneys::at($today->subDays(45)->utc(), function () use ($ana, $business): void {
            $this->joining->choose($ana, 'loan-officer');
            $this->onboarding->welcome($ana);
            ProviderLicence::query()->updateOrCreate(['user_id' => $ana->id, 'kind' => 'nmls'], ['number' => '1849023', 'status' => ProviderLicence::VERIFIED,
                'name_on_record' => 'Ana Ruiz', 'licence_type' => 'Mortgage Loan Originator (Texas SML)', 'expires_on' => CarbonImmutable::now()->addMonths(13)->endOfYear()->toDateString(), 'checked_via' => 'nmls_simulator']);
            $this->onboarding->addArea($ana, 'city', 'Katy', null, null);
            $this->onboarding->addArea($ana, 'city', 'Houston', null, null);
            $this->onboarding->addArea($ana, 'zip', null, '77494', null);

            // Her own category's Pro plan, priced as on Join and Plan and billing (S23.5 B096).
            $category = ProviderCategory::query()->where('key', 'loan-officer')->first();
            $pro = $category === null ? null : $this->plans->price($category, 'pro', 'TX')?->product;

            if ($pro !== null) {
                $this->entitlements->grant($ana, ['provider.pro'], EntitlementSource::Admin, null, 'TX');
                $this->onboarding->planBought($ana, $business, $pro);
            }

            $this->onboarding->acceptRules($ana, NetworkRules::VERSION);
        });

        try {
            $this->profiles->save($ana, [
                'bio' => 'I help Katy and Houston buyers get to closing on time: pre-approvals in 24 hours, clear fee sheets, and updates to you and your agent at every step.',
                'bio_es' => 'Ayudo a compradores de Katy y Houston a cerrar a tiempo: preaprobaciones en 24 horas, costos claros y avisos a usted y a su agente en cada paso.',
                'services' => ['Conventional loans', 'FHA and VA', 'First-time buyer programs', 'Down payment assistance'],
                'specialities' => ['First-time buyers', 'Self-employed borrowers', 'Spanish-speaking families'],
                'response_hours' => 2,
                'resources' => [['title' => 'Texas down payment assistance: 2027 guide', 'url' => 'https://www.tdhca.texas.gov/homebuyer-programs'],
                    ['title' => 'What lenders look at: a one-page checklist', 'url' => 'https://www.consumerfinance.gov/owning-a-home/']],
                'sessions' => [['title' => 'Rates and buydowns: what to tell buyers this month', 'minutes' => 30]],
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        $profile = ProviderProfile::query()->where('user_id', $ana->id)->first();

        if ($profile === null) {
            return;
        }

        $this->connections($ana, $profile, $today);
        $this->community($ana, $today);
    }

    private function connections(User $ana, ProviderProfile $profile, CarbonImmutable $today): void
    {
        $request = static fn (User $agent, string $status, int $daysAgo, string $by): ProviderRequest => ProviderRequest::query()->create([
            'uuid' => (string) Str::uuid7(), 'provider_profile_id' => $profile->id, 'provider_id' => $ana->id, 'agent_id' => $agent->id, 'provider_category_id' => $profile->provider_category_id,
            'message' => 'Hi! I work with a lot of first-time buyers in Katy and would love to be a resource for your clients.', 'status' => $status, 'initiated_by' => $by,
            'expires_at' => $today->subDays($daysAgo)->addDays(14)->utc(), 'responded_at' => $status === ProviderRequest::PENDING ? null : $today->subDays($daysAgo - 1)->utc(),
            'created_at' => $today->subDays($daysAgo)->utc(),
        ]);
        $james = User::query()->where('email', Personas::email('james.miller'))->first();
        $elena = DemoCast::user('Elena Torres');
        $grace = DemoCast::user('Grace Kim');

        foreach (array_filter([[$james, 5, 'Ana got my buyers pre-approved over a weekend and kept everyone updated. My first call for Katy loans.', 32],
            [$elena, 4, 'Responsive and clear fee sheets. Closing moved two days, but she told us early.', 18]], static fn (array $r): bool => $r[0] instanceof User) as [$agent, $rating, $body, $daysAgo]) {
            /** @var User $agent */
            $accepted = $request($agent, ProviderRequest::ACCEPTED, $daysAgo, ProviderRequest::BY_PROVIDER);
            // Accepting starts the chat, as in the app, so every connection has Message (S23.15, B369).
            $hello = __('providers.network.hello', ['name' => (string) $agent->name], $agent->preferredLocale());

            $chatting = Conversation::query()->where('kind', Conversation::DIRECT)->whereHas('participants', static fn ($q) => $q->where('user_id', $agent->id))
                ->whereHas('participants', static fn ($q) => $q->where('user_id', $ana->id))->exists();

            try {
                $chatting || app(Conversations::class)->start($agent, [$ana->id], is_string($hello) ? $hello : '');
            } catch (Throwable $e) {
                report($e);
            }

            ProviderReview::query()->create(['uuid' => (string) Str::uuid7(), 'provider_profile_id' => $profile->id, 'agent_id' => $agent->id, 'provider_request_id' => $accepted->id,
                'rating' => $rating, 'body' => $body, 'created_at' => $today->subDays($daysAgo - 12)->utc()]);
        }

        if ($grace !== null) {
            $request($grace, ProviderRequest::PENDING, 2, ProviderRequest::BY_PROVIDER);
        }
    }

    private function community(User $ana, CarbonImmutable $today): void
    {
        try {
            $community = $this->communities->forOwner($ana);
            $this->communities->update($ana, 'Katy Home Loans: first-time buyer club', 'Short tips for agents with first-time buyers in Katy and Houston, and a live Q&A every month.');

            foreach (array_filter([User::query()->where('email', Personas::email('james.miller'))->first(), DemoCast::user('Elena Torres'), DemoCast::user('Grace Kim')]) as $member) {
                $this->communities->join($member, (string) $community->invite_code, 'code');
            }

            $this->communities->post($ana, $community->uuid, 'Rates dipped this week. If your buyers locked in October, ask me about a float-down before they close.');
            $this->communities->addResource($ana, 'Texas down payment assistance: 2027 guide', 'https://www.tdhca.texas.gov/homebuyer-programs');
            $this->communities->schedule($ana, ['title' => 'Live Q&A: rates and buydowns', 'about' => 'Thirty minutes on what to tell buyers this month, then your questions.', 'format' => 'online',
                'starts_at' => $today->addDays(8)->setTime(12, 0), 'minutes' => 30, 'place' => null, 'join_url' => 'https://realpod.app/sessions', 'capacity' => 100, 'price_cents' => 0, 'ce_course' => null]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
