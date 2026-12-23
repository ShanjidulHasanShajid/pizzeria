<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Repositories;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;

/**
 * The saved orders. There is no delete: orders are kept for ever.
 */
interface OrderRepository
{
    public function find(int $id): ?Order;

    /**
     * For changing an order, inside a transaction: whoever else wants to change it waits until the
     * transaction is over, and then sees the new status.
     */
    public function findAndLock(int $id): ?Order;

    public function findByNumber(OrderNumber $number): ?Order;

    public function findByIdempotencyKey(IdempotencyKey $key): ?Order;

    /**
     * Inserts a new order with its lines, otherwise updates the status. New rows of the history
     * are added. Returns the id.
     */
    public function save(Order $order): int;
}
