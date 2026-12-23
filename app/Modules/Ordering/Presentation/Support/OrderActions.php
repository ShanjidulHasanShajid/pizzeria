<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Support;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;

/**
 * What the button for the next step says.
 */
final class OrderActions
{
    public static function label(OrderStatus $next, OrderType $type): string
    {
        return match ($next) {
            OrderStatus::Confirmed => 'Confirm the order',
            OrderStatus::Preparing => 'Start preparing',
            OrderStatus::OutForDelivery => 'Send out for delivery',
            OrderStatus::ReadyForPickup => 'Ready for pickup',
            OrderStatus::Delivered => $type === OrderType::Pickup ? 'Mark as picked up' : 'Mark as delivered',
            OrderStatus::Pending, OrderStatus::Cancelled => $next->label($type),
        };
    }
}
