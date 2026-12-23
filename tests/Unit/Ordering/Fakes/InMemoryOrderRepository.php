<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;

/**
 * An OrderRepository in an array, for use case tests.
 */
final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<int, Order> */
    public array $orders = [];

    public function find(int $id): ?Order
    {
        return $this->orders[$id] ?? null;
    }

    public function findAndLock(int $id): ?Order
    {
        return $this->find($id);
    }

    public function findByNumber(OrderNumber $number): ?Order
    {
        return $this->first(fn (Order $order): bool => $order->number()->equals($number));
    }

    public function findByIdempotencyKey(IdempotencyKey $key): ?Order
    {
        return $this->first(fn (Order $order): bool => $order->idempotencyKey()->equals($key));
    }

    public function save(Order $order): int
    {
        $id = $order->id() ?? count($this->orders) + 1;
        $this->orders[$id] = $order;

        return $id;
    }

    private function first(callable $matches): ?Order
    {
        foreach ($this->orders as $order) {
            if ($matches($order)) {
                return $order;
            }
        }

        return null;
    }
}
