<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Orders;

use App\Modules\Ordering\Application\DTOs\CancelOrderInput;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\EventPublisher;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * Cancels an order that is not finished. The reason is required.
 */
final class CancelOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly TransactionManager $transactions,
        private readonly EventPublisher $events,
        private readonly Clock $clock,
    ) {}

    public function handle(CancelOrderInput $input): void
    {
        $this->transactions->run(function () use ($input): void {
            $order = $this->orders->findAndLock($input->orderId)
                ?? throw EntityNotFound::withId('Order', $input->orderId);

            $order->cancel($input->reason, $input->cancelledBy, $this->clock->now());

            $this->orders->save($order);
            $this->events->publish(...$order->releaseEvents());
        });
    }
}
