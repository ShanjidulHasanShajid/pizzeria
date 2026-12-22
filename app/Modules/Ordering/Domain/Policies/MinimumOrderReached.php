<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * Only for delivery. The delivery fee does not count.
 */
final class MinimumOrderReached implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        $zone = $facts->zone;

        if ($facts->type !== OrderType::Delivery || $zone === null || $facts->isCartEmpty || ! $facts->subtotal->isLessThan($zone->minimumOrder)) {
            return null;
        }

        return CheckoutProblem::blocking('minimum', sprintf(
            'The minimum order for %s is %s. Add items for %s more.',
            $zone->name,
            $this->text($zone->minimumOrder),
            $this->text($zone->minimumOrder->subtract($facts->subtotal)),
        ));
    }

    /** ৳300 and not ৳300.00. */
    private function text(Money $money): string
    {
        $taka = $money->toTakaString();

        return '৳'.(str_ends_with($taka, '.00') ? substr($taka, 0, -3) : $taka);
    }
}
