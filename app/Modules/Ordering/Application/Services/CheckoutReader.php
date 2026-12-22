<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Services;

use App\Modules\Ordering\Application\DTOs\CheckoutCart;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\CheckoutQuote;
use App\Modules\Ordering\Application\Ports\Branches;
use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Services\CheckoutRules;
use App\Modules\Ordering\Domain\Services\TimeSlots;
use App\Modules\Ordering\Domain\Services\VatCalculator;
use App\Modules\Ordering\Domain\ValueObjects\AvailableTimes;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\RequestedTime;
use App\Modules\Ordering\Domain\ValueObjects\ServingBranch;
use App\Modules\Ordering\Domain\ValueObjects\VatRule;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * Collects everything about a checkout and asks the rules. The preview and placing the order use
 * the same code, so what is shown is what is ordered. It changes nothing.
 */
final class CheckoutReader
{
    public function __construct(
        private readonly CartReader $carts,
        private readonly Branches $branches,
        private readonly BranchSchedule $schedule,
        private readonly SettingsReader $settings,
        private readonly DeliveryZoneRepository $zones,
        private readonly CheckoutRules $rules,
        private readonly TimeSlots $timeSlots,
        private readonly VatCalculator $vatCalculator,
        private readonly Clock $clock,
    ) {}

    public function read(CheckoutChoices $choices): CheckoutQuote
    {
        $cart = $this->carts->read();
        $settings = $this->settings->checkout();

        $zone = $choices->type === OrderType::Delivery && $choices->zoneId !== null ? $this->zones->find($choices->zoneId) : null;
        $branch = $this->branch($choices, $zone);
        $times = $branch === null ? null : $this->times($branch, $cart);
        $time = RequestedTime::tryFrom($choices->time, $this->clock->now()->getTimezone());

        return new CheckoutQuote(
            $cart,
            $this->totals($cart, $zone, $settings->vatRule),
            $branch,
            $zone,
            $times,
            $time,
            $this->rules->problems(new CheckoutFacts(
                $settings->isStoreOpen,
                $cart->isEmpty(),
                $cart->hasUnavailableLines(),
                $cart->subtotal(),
                $choices->type,
                $branch,
                $zone?->details(),
                $zone !== null && $zone->isActive(),
                $times,
                $time,
            )),
        );
    }

    private function branch(CheckoutChoices $choices, ?DeliveryZone $zone): ?ServingBranch
    {
        $id = $choices->type === OrderType::Delivery ? $zone?->details()->locationId : $choices->locationId;
        $branch = $id === null ? null : $this->branches->find($id);

        return $branch === null ? null : new ServingBranch($branch->id, $branch->name, $branch->isActive, $branch->isPickupAvailable);
    }

    private function times(ServingBranch $branch, CheckoutCart $cart): AvailableTimes
    {
        $now = $this->clock->now();
        $plan = $this->schedule->plan($branch->id, $now, $this->timeSlots->end($now));

        return $this->timeSlots->available($now, $cart->longestLeadMinutes(), $plan);
    }

    private function totals(CheckoutCart $cart, ?DeliveryZone $zone, VatRule $vatRule): OrderTotals
    {
        $subtotal = $cart->subtotal();

        return OrderTotals::of(
            $subtotal,
            Money::zero(), // coupons: Phase 19
            $zone === null ? Money::zero() : $zone->details()->fee,
            $this->vatCalculator->vat($subtotal, $vatRule),
            $vatRule->pricesIncludeVat,
        );
    }
}
