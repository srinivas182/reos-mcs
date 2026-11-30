<?php

declare(strict_types=1);

namespace App\Associations;

use App\Billing\Buyer;
use App\Billing\OrderStatus;
use App\Billing\PriceInterval;
use App\Billing\ProductKind;
use App\Billing\ProductStatus;
use App\Billing\Refunds;
use App\Enums\StateStatus;
use App\Models\AssociationEvent;
use App\Models\AssociationEventRegistration;
use App\Models\AssociationMember;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\Price;
use App\Models\Product;
use App\Models\State;
use App\Models\User;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Paid association events (C21.7, ADR 0111): a member price and a public
 * price, sold through REOS billing.
 *
 * - **Prices:** members pay the member price (empty: free). Anyone else
 *   pays the public price; with no public price the event is for members
 *   only. A member never pays more than the public price.
 * - **Products:** one per price, sold by the association, so its payouts
 *   get the sale less REOS's platform fee (B5.2b). The member price's
 *   product is refused at checkout for anyone who isn't an active member.
 * - **A seat is held** while the person pays, and is theirs once the order
 *   is paid. CE comes on attendance, as for free events.
 * - **Refunds:** cancelling up to 24 hours before refunds in full. The
 *   association cancelling the event refunds everyone.
 *
 * @phpstan-type Prices array{member: int|null, public: int|null}
 */
final readonly class AssociationEventSales
{
    /** Cancel up to this many hours before the start for a refund. */
    public const REFUND_HOURS = 24;

    public function __construct(private Tenancy $tenancy, private Refunds $refunds) {}

    /** Whether the event charges anyone. */
    public static function paid(AssociationEvent $event): bool
    {
        return ($event->member_price_cents ?? 0) > 0 || ($event->public_price_cents ?? 0) > 0;
    }

    /** @return Prices */
    public static function prices(AssociationEvent $event): array
    {
        return ['member' => $event->member_price_cents, 'public' => $event->public_price_cents];
    }

    /** What this person pays: 0 for free, null when they can't register (members only). */
    public function priceFor(AssociationEvent $event, User $user): ?int
    {
        if ($this->isMember($event->organisation_id, $user)) {
            return min($event->member_price_cents ?? 0, $event->public_price_cents ?? PHP_INT_MAX);
        }

        return $event->public_price_cents;
    }

    public function isMember(int $associationId, User $user): bool
    {
        return $this->tenancy->asPlatform(static fn () => AssociationMember::query()->where('organisation_id', $associationId)->where('user_id', $user->id)->where('status', 'active')->exists());
    }

    /** Sets up the products checkout sells, for an event that charges. */
    public function stock(Organisation $association, AssociationEvent $event): void
    {
        $this->tenancy->asPlatform(function () use ($association, $event): void {
            $public = ($event->public_price_cents ?? 0) > 0 ? $this->product($association, $event, 'public', (int) $event->public_price_cents) : null;
            $member = ($event->member_price_cents ?? 0) > 0 ? $this->product($association, $event, 'member', (int) $event->member_price_cents) : null;
            $event->forceFill(['product_id' => $public?->id, 'member_product_id' => $member?->id])->save();
        });
    }

    /** Where this person pays for their seat, or null when it's free for them. */
    public function checkoutUrl(AssociationEvent $event, User $user): ?string
    {
        $cents = $this->priceFor($event, $user);

        if ($cents === null || $cents === 0) {
            return null;
        }

        // A member pays the member price, unless the public price is lower.
        $productId = $event->member_product_id !== null && $cents === $event->member_price_cents && $this->isMember($event->organisation_id, $user) ? $event->member_product_id : $event->product_id;
        $price = $productId === null ? null : Price::query()->where('product_id', $productId)->where('state_code', $user->current_state ?? 'TX')->first() ?? Price::query()->where('product_id', $productId)->orderBy('id')->first();

        return $price === null ? null : route('checkout.show', $price);
    }

    /** Checkout asks before selling: the member price is for active members only. */
    public function mayBuy(User $buyer, Product $product): bool
    {
        $event = $this->tenancy->asPlatform(static fn () => AssociationEvent::query()->where('member_product_id', $product->id)->first());

        return $event === null || $this->isMember($event->organisation_id, $buyer);
    }

    /** A paid order: the held seat is theirs. */
    public function fulfilled(Order $order): void
    {
        $this->tenancy->asPlatform(static function () use ($order): void {
            $event = AssociationEvent::query()->where('product_id', $order->product_id)->orWhere('member_product_id', $order->product_id)->first();

            if ($event === null || $order->user_id === null) {
                return;
            }

            AssociationEventRegistration::query()->updateOrCreate(
                ['association_event_id' => $event->id, 'user_id' => $order->user_id],
                ['organisation_id' => $event->organisation_id, 'status' => 'going', 'price' => $event->member_product_id === $order->product_id ? 'member' : 'public', 'order_id' => $order->id],
            );
        });
    }

    /** Whether a paid registration can still be cancelled with a refund. */
    public static function refundable(AssociationEvent $event, ?CarbonImmutable $now = null): bool
    {
        return ($now ?? CarbonImmutable::now())->addHours(self::REFUND_HOURS)->lessThanOrEqualTo($event->starts_at);
    }

    /** Refunds a registration's order in full (cancelled in time, or the event was cancelled). */
    public function refund(AssociationEventRegistration $registration, User $actor, string $reason): void
    {
        $order = $registration->order_id === null ? null : Order::query()->find($registration->order_id);

        if ($order === null || $order->status !== OrderStatus::Paid) {
            return;
        }

        try {
            $this->refunds->refund($order, null, $reason, $actor, bySessionRules: true);
        } catch (Throwable $e) {
            // The order stays paid; the daily reconciliation (B5.3) lists it for REOS.
            report($e);
        }
    }

    private function product(Organisation $association, AssociationEvent $event, string $which, int $cents): Product
    {
        $product = Product::query()->updateOrCreate(['key' => "association-event-{$event->uuid}-{$which}"], [
            'name' => mb_substr($which === 'member' ? __('associations.events.memberProduct', ['title' => $event->title]) : $event->title, 0, 120),
            'kind' => ProductKind::Session, 'buyer' => Buyer::Agent, 'includes' => [], 'features' => [],
            'seller_organisation_id' => $association->id, 'status' => ProductStatus::Live,
        ]);

        foreach (State::query()->where('status', StateStatus::Live)->pluck('code') as $code) {
            Price::query()->updateOrCreate(
                ['product_id' => $product->id, 'state_code' => $code, 'interval' => PriceInterval::Once],
                ['amount_cents' => $cents, 'currency' => 'usd', 'starts_at' => now(), 'ends_at' => null],
            );
        }

        return $product;
    }
}
