<?php

declare(strict_types=1);

namespace App\Site;

use App\Billing\Buyer;
use App\Billing\Packages;
use App\Billing\ProductKind;
use App\Billing\ProductStatus;
use App\Enums\StateStatus;
use App\Models\Price;
use App\Models\ProviderCategory;
use App\Models\State;
use App\Models\User;
use App\ProviderNetwork\ProviderPlans;

/**
 * Live plans for the website's Packages sections (S22): the current prices
 * from Plans and pricing (web journey screen 67) for one kind of buyer in
 * the site's state. Candidates get the same list as the Packages page
 * (with sponsor discounts and, when signed in, their own price).
 *
 * @phpstan-type Plan array{id: int, product: string, description: string|null, includes: list<string>, interval: string, amount: int, charge: int|null}
 */
final readonly class SitePlans
{
    /** What the website prices: packages and plans (not courses, credit packs, seats or sessions). */
    private const KINDS = [ProductKind::Package->value, ProductKind::Plan->value];

    public function __construct(private Packages $packages, private ProviderPlans $providerPlans) {}

    /** The state the website prices in: the first live state, Texas before any is live. */
    public function state(): string
    {
        $code = State::query()->where('status', StateStatus::Live)->orderBy('name')->value('code');

        return is_string($code) ? $code : 'TX';
    }

    /** The site's state by name, for "{state}" in the website's words (Texas before any is live). */
    public function stateName(): string
    {
        $name = State::query()->where('code', $this->state())->value('name');

        return is_string($name) ? $name : 'Texas';
    }

    /** @return list<Plan> */
    public function forBuyer(Buyer $buyer, ?User $viewer): array
    {
        $state = $this->state();

        if ($buyer === Buyer::Candidate) {
            // Packages and plans only: courses, credit packs and instructor sessions are bought inside RealPod.
            $packages = array_filter($this->packages->in($state, $viewer), static fn (array $p): bool => in_array($p['kind'], self::KINDS, true));

            return array_values(array_map(static fn (array $p): array => [
                'id' => $p['id'], 'product' => $p['product'], 'description' => $p['description'], 'includes' => $p['includes'],
                'interval' => $p['interval'], 'amount' => $p['amount'], 'charge' => $p['charge'],
            ], $packages));
        }

        if ($buyer === Buyer::Provider) {
            return $this->providerCategories($state);
        }

        $list = [];
        $prices = Price::query()->with('product')->current()->where('state_code', $state)
            ->whereHas('product', static fn ($q) => $q->where('buyer', $buyer)->where('status', ProductStatus::Live)->whereIn('kind', self::KINDS))
            ->orderBy('amount_cents')->get();

        foreach ($prices as $price) {
            $list[] = [
                'id' => $price->id, 'product' => $price->product->name, 'description' => $price->product->description,
                'includes' => $price->product->includes ?? [], 'interval' => $price->interval->value, 'amount' => $price->amount_cents, 'charge' => null,
            ];
        }

        return $list;
    }

    /**
     * Providers: one card per live category, from its cheapest plan, with
     * Listed, Pro and Partner each priced (S23.8, B115). These prices are
     * set per category on Provider categories, not as products.
     *
     * @return list<Plan>
     */
    private function providerCategories(string $state): array
    {
        $money = static fn (int $cents): string => '$'.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);
        $list = [];

        foreach (ProviderCategory::query()->where('status', 'live')->orderBy('name')->get() as $category) {
            $plans = $this->providerPlans->for($category, $state);

            if ($plans === []) {
                continue;
            }

            $list[] = [
                'id' => -$category->id, 'product' => $category->name, 'description' => $category->description,
                'includes' => array_map(static fn (array $p): string => __('site.blocks.providerTier', [
                    'tier' => __('providers.onboarding.plan.names.'.$p['tier']), 'price' => $money($p['monthly']), 'areas' => $p['areas'],
                ]), $plans),
                'interval' => 'month', 'amount' => $plans[0]['monthly'], 'charge' => null,
            ];
        }

        return $list;
    }
}
