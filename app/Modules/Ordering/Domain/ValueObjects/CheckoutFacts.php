<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * Everything the checkout policies look at. What the customer has not chosen yet is null.
 */
final readonly class CheckoutFacts
{
    /**
     * @param  Money  $subtotal  of the lines that can be ordered
     * @param  ?ServingBranch  $branch  the chosen branch, or the one that serves the zone
     * @param  ?AvailableTimes  $times  null without a branch
     */
    public function __construct(
        public bool $isStoreOpen,
        public bool $isCartEmpty,
        public bool $hasUnavailableLines,
        public Money $subtotal,
        public OrderType $type,
        public ?ServingBranch $branch,
        public ?DeliveryZoneDetails $zone,
        public bool $isZoneActive,
        public ?AvailableTimes $times,
        public ?RequestedTime $time,
    ) {}
}
