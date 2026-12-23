<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Orders;

use App\Modules\Ordering\Application\DTOs\ChangeOrderStatusInput;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\EventPublisher;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * Moves an order to its next status. The order is locked, so when two people click at the same
 * moment, the second one is refused and the history has one row.
 */
final class ChangeOrderStatus
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly TransactionManager $transactions,
        private readonly EventPublisher $events,
        private readonly Clock $clock,
    ) {}

    public function handle(ChangeOrderStatusInput $input): void
    {
        $this->transactions->run(function () use ($input): void {
            $order = $this->orders->findAndLock($input->orderId)
                ?? throw EntityNotFound::withId('Order', $input->orderId);

            $order->changeStatus($input->status, $input->note, $input->changedBy, $this->clock->now());

            $this->orders->save($order);
            // The publisher waits for the commit.
            $this->events->publish(...$order->releaseEvents());
        });
    }
}
