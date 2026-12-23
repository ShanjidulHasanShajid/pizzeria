<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Entities;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\Events\OrderCancelled;
use App\Modules\Ordering\Domain\Events\OrderPlaced;
use App\Modules\Ordering\Domain\Events\OrderStatusChanged;
use App\Modules\Ordering\Domain\Exceptions\InvalidStatusChange;
use App\Modules\Ordering\Domain\Exceptions\OrderRejected;
use App\Modules\Ordering\Domain\Services\FieldChecker;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Ordering\Domain\ValueObjects\StatusChange;
use App\Modules\Shared\Domain\Entities\AggregateRoot;
use App\Modules\Shared\Domain\ValueObjects\Money;
use DateTimeImmutable;

/**
 * An order. After placing, only its status and its payment status can change; everything else stays as it was ordered.
 * Every change of the status is in its history, and orders are never deleted.
 */
final class Order extends AggregateRoot
{
    public const REASON_MAX_LENGTH = 500;

    public const NOTE_MAX_LENGTH = 500;

    /**
     * @param  list<OrderLine>  $lines
     * @param  list<StatusChange>  $history  oldest first
     */
    private function __construct(
        private readonly ?int $id,
        private readonly OrderNumber $number,
        private readonly IdempotencyKey $idempotencyKey,
        private readonly ?int $userId,
        private readonly CustomerDetails $customer,
        private readonly FulfilmentDetails $fulfilment,
        private readonly ?GiftDetails $gift,
        private readonly array $lines,
        private readonly OrderTotals $totals,
        private readonly PaymentMethod $paymentMethod,
        private PaymentStatus $paymentStatus,
        private OrderStatus $status,
        private ?string $cancelledReason,
        private array $history,
        private readonly DateTimeImmutable $placedAt,
    ) {}

    /**
     * @param  ?int  $userId  null for a guest
     * @param  list<OrderLine>  $lines
     */
    public static function place(
        OrderNumber $number,
        IdempotencyKey $idempotencyKey,
        ?int $userId,
        CustomerDetails $customer,
        FulfilmentDetails $fulfilment,
        ?GiftDetails $gift,
        array $lines,
        OrderTotals $totals,
        PaymentMethod $paymentMethod,
        DateTimeImmutable $now,
    ): self {
        if ($lines === []) {
            throw OrderRejected::withoutLines();
        }

        $sum = array_reduce($lines, fn (Money $sum, OrderLine $line): Money => $sum->add($line->lineTotal()), Money::zero());

        if (! $sum->equals($totals->subtotal)) {
            throw OrderRejected::wrongSubtotal();
        }

        $order = new self(
            null, $number, $idempotencyKey, $userId, $customer, $fulfilment, $gift, $lines, $totals,
            $paymentMethod, PaymentStatus::Unpaid, OrderStatus::Pending, null,
            [new StatusChange(null, OrderStatus::Pending, null, $userId, $now)], $now,
        );
        $order->record(new OrderPlaced($number, $userId, $totals->total, $now));

        return $order;
    }

    /**
     * Rebuilds a saved order. Only the mapper and tests call this.
     *
     * @param  list<OrderLine>  $lines
     * @param  list<StatusChange>  $history  oldest first
     */
    public static function reconstitute(
        int $id,
        OrderNumber $number,
        IdempotencyKey $idempotencyKey,
        ?int $userId,
        CustomerDetails $customer,
        FulfilmentDetails $fulfilment,
        ?GiftDetails $gift,
        array $lines,
        OrderTotals $totals,
        PaymentMethod $paymentMethod,
        PaymentStatus $paymentStatus,
        OrderStatus $status,
        ?string $cancelledReason,
        array $history,
        DateTimeImmutable $placedAt,
    ): self {
        return new self(
            $id, $number, $idempotencyKey, $userId, $customer, $fulfilment, $gift, $lines, $totals,
            $paymentMethod, $paymentStatus, $status, $cancelledReason, $history, $placedAt,
        );
    }

    /**
     * The next step. Cancelling needs a reason, so it has its own method.
     * A cash order is paid when it is delivered or picked up (owner-decided 2026-12-22).
     */
    public function changeStatus(OrderStatus $new, string $note, ?int $changedBy, DateTimeImmutable $now): void
    {
        if ($new === OrderStatus::Cancelled) {
            throw InvalidStatusChange::cancelNeedsReason();
        }

        $checker = new FieldChecker;
        $note = $checker->optionalText('note', $note, self::NOTE_MAX_LENGTH);
        $checker->throwIfAnyFailed();

        $old = $this->status;
        $this->moveTo($new, $note === '' ? null : $note, $changedBy, $now);

        if ($new === OrderStatus::Delivered && $this->paymentMethod->isPaidAtHandover()) {
            $this->paymentStatus = PaymentStatus::Paid;
        }

        $this->record(new OrderStatusChanged($this->number, $old, $new, $now));
    }

    public function cancel(string $reason, ?int $changedBy, DateTimeImmutable $now): void
    {
        $checker = new FieldChecker;
        $reason = $checker->text('reason', $reason, self::REASON_MAX_LENGTH);
        $checker->throwIfAnyFailed();

        $this->moveTo(OrderStatus::Cancelled, $reason, $changedBy, $now);
        $this->cancelledReason = $reason;
        $this->record(new OrderCancelled($this->number, $reason, $now));
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function number(): OrderNumber
    {
        return $this->number;
    }

    public function idempotencyKey(): IdempotencyKey
    {
        return $this->idempotencyKey;
    }

    /** Null for a guest. */
    public function userId(): ?int
    {
        return $this->userId;
    }

    public function customer(): CustomerDetails
    {
        return $this->customer;
    }

    public function fulfilment(): FulfilmentDetails
    {
        return $this->fulfilment;
    }

    public function gift(): ?GiftDetails
    {
        return $this->gift;
    }

    /**
     * @return list<OrderLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }

    public function totals(): OrderTotals
    {
        return $this->totals;
    }

    public function paymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function paymentStatus(): PaymentStatus
    {
        return $this->paymentStatus;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function cancelledReason(): ?string
    {
        return $this->cancelledReason;
    }

    /**
     * @return list<StatusChange> oldest first; it only grows
     */
    public function history(): array
    {
        return $this->history;
    }

    public function placedAt(): DateTimeImmutable
    {
        return $this->placedAt;
    }

    private function moveTo(OrderStatus $new, ?string $note, ?int $changedBy, DateTimeImmutable $now): void
    {
        $type = $this->fulfilment->type;

        if (! $this->status->canTransitionTo($new, $type)) {
            throw InvalidStatusChange::notAllowed($this->status, $new, $type);
        }

        $this->history[] = new StatusChange($this->status, $new, $note, $changedBy, $now);
        $this->status = $new;
    }
}
