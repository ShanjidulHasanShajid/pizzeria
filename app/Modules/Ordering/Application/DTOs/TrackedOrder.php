<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use DateTimeImmutable;

/**
 * An order as its customer sees it. Without staff notes and without who changed what.
 */
final readonly class TrackedOrder
{
    /**
     * @param  ?DateTimeImmutable  $scheduledAt  null means as soon as possible
     * @param  list<TrackedOrderLine>  $lines
     * @param  array<string, DateTimeImmutable>  $reachedAt  status value => when the order got there
     */
    public function __construct(
        public string $number,
        public OrderType $type,
        public OrderStatus $status,
        public DateTimeImmutable $placedAt,
        public ?DateTimeImmutable $scheduledAt,
        public string $customerName,
        public string $locationName,
        public ?string $zoneName,
        public ?string $address,
        public ?string $notes,
        public array $lines,
        public OrderTotals $totals,
        public PaymentMethod $paymentMethod,
        public PaymentStatus $paymentStatus,
        public array $reachedAt,
        public ?string $cancelledReason,
        public ?GiftDetails $gift,
    ) {}

    public static function fromOrder(Order $order): self
    {
        $reachedAt = [];

        foreach ($order->history() as $change) {
            $reachedAt[$change->to->value] = $change->at;
        }

        return new self(
            $order->number()->value(),
            $order->fulfilment()->type,
            $order->status(),
            $order->placedAt(),
            $order->fulfilment()->scheduledAt,
            $order->customer()->name,
            $order->fulfilment()->locationName,
            $order->fulfilment()->zoneName,
            $order->fulfilment()->address,
            $order->fulfilment()->notes,
            array_map(self::line(...), $order->lines()),
            $order->totals(),
            $order->paymentMethod(),
            $order->paymentStatus(),
            $reachedAt,
            $order->cancelledReason(),
            $order->gift(),
        );
    }

    private static function line(OrderLine $line): TrackedOrderLine
    {
        return new TrackedOrderLine(
            $line->productName(),
            $line->variantLabel(),
            array_map(fn (OrderLineOption $option): string => "{$option->groupTitle}: {$option->name}", $line->options()),
            $line->note(),
            $line->quantity()->value(),
            $line->lineTotal(),
            array_map(fn (OrderComboItem $item): string => $item->description(), $line->comboItems()),
        );
    }
}
