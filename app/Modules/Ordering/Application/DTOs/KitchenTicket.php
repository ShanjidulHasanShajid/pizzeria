<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use DateTimeImmutable;

/**
 * What the kitchen needs, grouped by station. No prices, no phone and no address: the kitchen does
 * not need them, and tickets lie around.
 */
final readonly class KitchenTicket
{
    /**
     * @param  ?DateTimeImmutable  $scheduledAt  null means as soon as possible
     * @param  list<KitchenTicketStation>  $stations  in the order in which they first appear in the order
     */
    public function __construct(
        public string $number,
        public OrderType $type,
        public OrderStatus $status,
        public DateTimeImmutable $placedAt,
        public ?DateTimeImmutable $scheduledAt,
        public string $customerName,
        public ?string $notes,
        public array $stations,
    ) {}

    public static function fromOrder(Order $order): self
    {
        $linesOf = [];

        foreach ($order->lines() as $line) {
            $linesOf[$line->kitchenStation()][] = new KitchenTicketLine(
                $line->quantity()->value(),
                $line->productName(),
                $line->variantLabel(),
                array_map(fn (OrderLineOption $option): string => "{$option->groupTitle}: {$option->name}", $line->options()),
                $line->note(),
            );
        }

        $stations = [];

        foreach ($linesOf as $name => $lines) {
            // (string): PHP turns a key such as "2" into a number.
            $stations[] = new KitchenTicketStation((string) $name === '' ? 'Other' : (string) $name, $lines);
        }

        return new self(
            $order->number()->value(),
            $order->fulfilment()->type,
            $order->status(),
            $order->placedAt(),
            $order->fulfilment()->scheduledAt,
            $order->customer()->name,
            $order->fulfilment()->notes,
            $stations,
        );
    }
}
