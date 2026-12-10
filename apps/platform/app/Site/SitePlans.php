<?php

declare(strict_types=1);

namespace App\Site;

use App\Billing\Buyer;
use App\Billing\Packages;
use App\Billing\ProductKind;
use App\Billing\ProductStatus;
use App\Enums\StateStatus;
use App\Models\Price;
use App\Models\State;
use App\Models\User;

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

    public function __construct(private Packages $packages) {}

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
}
