<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\StatusChange;
use DateTimeImmutable;

/**
 * An order as the staff sees it: everything, also the notes and who changed what.
 */
final readonly class AdminOrderDetail
{
    /**
     * @param  list<AdminOrderLine>  $lines
     * @param  list<AdminStatusChange>  $history  oldest first
     * @param  ?OrderStatus  $nextStatus  the only step that is possible, or null at the end
     */
    public function __construct(
        public int $id,
        public string $number,
        public DateTimeImmutable $placedAt,
        public bool $isGuest,
        public CustomerDetails $customer,
        public FulfilmentDetails $fulfilment,
        public ?GiftDetails $gift,
        public array $lines,
        public OrderTotals $totals,
        public PaymentMethod $paymentMethod,
        public PaymentStatus $paymentStatus,
        public OrderStatus $status,
        public ?OrderStatus $nextStatus,
        public bool $canBeCancelled,
        public ?string $cancelledReason,
        public array $history,
    ) {}

    /**
     * @param  array<int, string>  $names  user id => name, of everybody in the history
     */
    public static function fromOrder(Order $order, array $names): self
    {
        return new self(
            (int) $order->id(),
            $order->number()->value(),
            $order->placedAt(),
            $order->userId() === null,
            $order->customer(),
            $order->fulfilment(),
            $order->gift(),
            array_map(fn (OrderLine $line): AdminOrderLine => new AdminOrderLine(
                $line->productName(),
                $line->variantLabel(),
                $line->options(),
                $line->note(),
                $line->unitPrice(),
                $line->quantity()->value(),
                $line->lineTotal(),
                $line->comboItems(),
            ), $order->lines()),
            $order->totals(),
            $order->paymentMethod(),
            $order->paymentStatus(),
            $order->status(),
            $order->status()->next($order->fulfilment()->type),
            ! $order->status()->isFinal(),
            $order->cancelledReason(),
            array_map(fn (StatusChange $change): AdminStatusChange => new AdminStatusChange(
                $change->to,
                $change->at,
                self::who($change, $names),
                $change->note,
            ), $order->history()),
        );
    }

    /**
     * @param  array<int, string>  $names
     */
    private static function who(StatusChange $change, array $names): string
    {
        if ($change->changedBy !== null) {
            return $names[$change->changedBy] ?? 'Deleted user';
        }

        // The first row is the ordering itself.
        return $change->from === null ? 'Guest' : 'System';
    }
}
