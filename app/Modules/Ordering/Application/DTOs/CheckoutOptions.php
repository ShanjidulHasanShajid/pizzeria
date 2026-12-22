<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * What the checkout form offers.
 */
final readonly class CheckoutOptions
{
    /**
     * @param  list<DeliveryZoneOption>  $zones  that are switched on, of active branches
     * @param  list<Branch>  $pickupBranches  active, with pickup
     */
    public function __construct(
        public array $zones,
        public array $pickupBranches,
    ) {}
}
