<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Services;

use App\Modules\Ordering\Domain\Policies\BranchOffersPickup;
use App\Modules\Ordering\Domain\Policies\CartCanBeOrdered;
use App\Modules\Ordering\Domain\Policies\CheckoutPolicy;
use App\Modules\Ordering\Domain\Policies\MinimumOrderReached;
use App\Modules\Ordering\Domain\Policies\StoreIsOpen;
use App\Modules\Ordering\Domain\Policies\TimeIsPossible;
use App\Modules\Ordering\Domain\Policies\ZoneIsServed;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

/**
 * All rules of the checkout, in one place.
 */
final class CheckoutRules
{
    /**
     * @return list<CheckoutProblem> empty when the order can be placed
     */
    public function problems(CheckoutFacts $facts): array
    {
        $problems = array_map(fn (CheckoutPolicy $policy): ?CheckoutProblem => $policy->check($facts), [
            new StoreIsOpen,
            new CartCanBeOrdered,
            new BranchOffersPickup,
            new ZoneIsServed,
            new MinimumOrderReached,
            new TimeIsPossible,
        ]);

        return array_values(array_filter($problems));
    }
}
