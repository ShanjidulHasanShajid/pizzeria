<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

final class ZoneIsServed implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        if ($facts->type !== OrderType::Delivery) {
            return null;
        }

        if ($facts->zone === null) {
            return CheckoutProblem::missing('delivery_zone_id', 'Choose your delivery zone.');
        }

        // The branch is null when it was deleted.
        return $facts->isZoneActive && $facts->branch !== null && $facts->branch->isActive
            ? null
            : CheckoutProblem::blocking('delivery_zone_id', 'We do not deliver to this zone at the moment. Choose another one.');
    }
}
