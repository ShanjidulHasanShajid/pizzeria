<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Queries;

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Infrastructure\Persistence\Mappers\OrderMapper;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;

/**
 * Number and phone are in one query, so a wrong number and a wrong phone cannot be told apart.
 */
final class EloquentOrderTrackingQuery implements OrderTrackingQuery
{
    public function __construct(private readonly OrderMapper $mapper) {}

    public function find(OrderNumber $number, PhoneNumber $phone): ?TrackedOrder
    {
        $model = Order::query()
            ->with(['lines', 'history'])
            ->where('order_number', $number->value())
            ->where('customer_phone', $phone->value())
            ->first();

        return $model === null ? null : TrackedOrder::fromOrder($this->mapper->toEntity($model));
    }
}
