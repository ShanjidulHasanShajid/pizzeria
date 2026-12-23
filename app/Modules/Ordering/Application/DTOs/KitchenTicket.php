<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use DateTimeImmutable;

/**
 * What the kitchen needs, grouped by station. No prices, no phone and no address: the kitchen does
 * not need them, and tickets lie around. A combo is taken apart: every item goes to its own station.
 */
final readonly class KitchenTicket
{
    /**
     * @param  ?DateTimeImmutable  $scheduledAt  null means as soon as possible
     * @param  list<KitchenTicketStation>  $stations  in the order in which they first appear in the order
     * @param  ?string  $giftFor  the name for the card, or null when nothing in the order is a gift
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
        public ?string $giftFor,
        public ?string $giftMessage,
    ) {}

    public static function fromOrder(Order $order): self
    {
        $linesOf = [];

        foreach ($order->lines() as $line) {
            if ($line->type() === OrderLineType::Combo) {
                foreach ($line->comboItems() as $item) {
                    $linesOf[$item->kitchenStation][] = self::comboItem($line, $item);
                }

                continue;
            }

            $linesOf[$line->kitchenStation()][] = new KitchenTicketLine(
                $line->quantity()->value(),
                $line->productName(),
                $line->variantLabel(),
                self::options($line->options()),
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
            $order->gift()?->recipientName,
            $order->gift()?->message,
        );
    }

    /**
     * Two combos with two pizzas each are four pizzas. The note goes to every item: nobody knows
     * which station it is for, and the stations may tear the ticket apart.
     */
    private static function comboItem(OrderLine $line, OrderComboItem $item): KitchenTicketLine
    {
        return new KitchenTicketLine(
            $line->quantity()->value() * $item->quantity,
            $item->productName,
            $item->variantLabel,
            self::options($item->options),
            $line->note(),
            $line->productName(),
        );
    }

    /**
     * @param  list<OrderLineOption>  $options
     * @return list<string>
     */
    private static function options(array $options): array
    {
        return array_map(fn (OrderLineOption $option): string => "{$option->groupTitle}: {$option->name}", $options);
    }
}
