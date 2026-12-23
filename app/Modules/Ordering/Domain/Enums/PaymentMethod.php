<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Enums;

/**
 * How the customer pays. Online payment comes in Phase 21.
 */
enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';

    /** The rider or the counter takes the money when the customer gets the order. */
    public function isPaidAtHandover(): bool
    {
        return match ($this) {
            self::CashOnDelivery => true,
        };
    }

    public function label(OrderType $type): string
    {
        return match ($this) {
            self::CashOnDelivery => $type === OrderType::Pickup ? 'Cash at pickup' : 'Cash on delivery',
        };
    }
}
