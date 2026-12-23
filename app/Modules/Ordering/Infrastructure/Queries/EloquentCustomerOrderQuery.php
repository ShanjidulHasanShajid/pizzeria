<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Queries;

use App\Modules\Ordering\Application\DTOs\CustomerOrderInput;
use App\Modules\Ordering\Application\DTOs\CustomerOrderPage;
use App\Modules\Ordering\Application\DTOs\CustomerOrderRow;
use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Application\Queries\CustomerOrderQuery;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Infrastructure\Persistence\Mappers\OrderMapper;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderLine;
use App\Modules\Shared\Domain\ValueObjects\Money;

final class EloquentCustomerOrderQuery implements CustomerOrderQuery
{
    public function __construct(private readonly OrderMapper $mapper) {}

    public function table(int $userId, int $page = 1, int $perPage = 10): CustomerOrderPage
    {
        $found = Order::query()
            ->with('lines')
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);

        return new CustomerOrderPage(
            array_values($found->getCollection()->map(fn (Order $order): CustomerOrderRow => $this->toRow($order))->all()),
            $found->total(),
            $found->currentPage(),
            $found->perPage(),
        );
    }

    public function order(CustomerOrderInput $input): ?TrackedOrder
    {
        $number = OrderNumber::tryFrom($input->number);

        $model = $number === null ? null : Order::query()
            ->with(['lines', 'history'])
            ->where('user_id', $input->userId)
            ->where('order_number', $number->value())
            ->first();

        return $model === null ? null : TrackedOrder::fromOrder($this->mapper->toEntity($model));
    }

    private function toRow(Order $order): CustomerOrderRow
    {
        return new CustomerOrderRow(
            $order->order_number,
            $order->created_at->toDateTimeImmutable(),
            $order->type,
            $order->status,
            $order->lines->map(fn (OrderLine $line): string => "{$line->quantity} × {$line->product_name}")->implode(', '),
            Money::fromPoisha($order->total),
        );
    }
}
