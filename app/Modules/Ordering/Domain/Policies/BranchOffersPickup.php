<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

final class BranchOffersPickup implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        if ($facts->type !== OrderType::Pickup) {
            return null;
        }

        if ($facts->branch === null) {
            return CheckoutProblem::missing('location_id', 'Choose the branch where you pick up.');
        }

        return $facts->branch->isActive && $facts->branch->isPickupAvailable
            ? null
            : CheckoutProblem::blocking('location_id', 'You cannot pick up at this branch at the moment. Choose another one.');
    }
}
