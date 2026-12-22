<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

/**
 * The setting "Store open" stops all orders, also those for later. The hours of a branch are
 * checked with the time.
 */
final class StoreIsOpen implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        return $facts->isStoreOpen
            ? null
            : CheckoutProblem::blocking('store', 'We are not taking orders at the moment. Please try again later.');
    }
}
