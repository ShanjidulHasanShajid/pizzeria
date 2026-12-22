<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Services;

use App\Modules\Ordering\Domain\ValueObjects\VatRule;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * How much VAT is in an amount, or comes on top of it. Rounded half up to whole poisha.
 */
final class VatCalculator
{
    private const WHOLE = 10_000; // 100 percent in basis points

    public function vat(Money $amount, VatRule $rule): Money
    {
        if (! $rule->pricesIncludeVat) {
            return $amount->percentage($rule->percentage);
        }

        // 115 taka with 15 percent inside: 115 x 15 / 115 = 15 taka.
        $rate = $rule->percentage->basisPoints();
        $divisor = self::WHOLE + $rate;

        return Money::fromPoisha(intdiv(2 * $amount->poisha() * $rate + $divisor, 2 * $divisor));
    }
}
