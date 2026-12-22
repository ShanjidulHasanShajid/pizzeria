<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Checkout;

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Application\DTOs\TrackOrderInput;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;

/**
 * Finds an order by number and phone. Null for a wrong number, a wrong phone and for nonsense alike,
 * so nobody learns which order numbers exist.
 */
final class TrackOrder
{
    public function __construct(private readonly OrderTrackingQuery $orders) {}

    public function handle(TrackOrderInput $input): ?TrackedOrder
    {
        $number = OrderNumber::tryFrom($input->number);
        $phone = PhoneNumber::tryFrom($input->phone);

        return $number === null || $phone === null ? null : $this->orders->find($number, $phone);
    }
}
