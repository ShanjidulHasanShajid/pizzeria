<?php

declare(strict_types=1);

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\Events\OrderCancelled;
use App\Modules\Ordering\Domain\Events\OrderPlaced;
use App\Modules\Ordering\Domain\Events\OrderStatusChanged;
use App\Modules\Ordering\Domain\Exceptions\InvalidStatusChange;
use App\Modules\Ordering\Domain\Exceptions\OrderRejected;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

beforeEach(function (): void {
    $this->now = new DateTimeImmutable('2026-11-26 12:00');
    $this->line = OrderLine::standard(10, 'Margherita', 'Medium', 'Oven', [], null, Money::fromTaka(450), Quantity::of(2));
    $this->place = fn (array $lines, int $subtotal): Order => Order::place(
        OrderNumber::fromString('PZ-7K4M2Q'),
        IdempotencyKey::fromString('0123456789abcdef'),
        7,
        CustomerDetails::fromInput('Rahim', '01712345678', ''),
        FulfilmentDetails::delivery(1, 'Gulshan branch', 2, 'Banani', 'House 5', null, ''),
        null,
        $lines,
        OrderTotals::of(Money::fromTaka($subtotal), Money::zero(), Money::fromTaka(80), Money::zero(), true),
        PaymentMethod::CashOnDelivery,
        $this->now,
    );
    $this->order = ($this->place)([$this->line], 900);
    $this->later = $this->now->modify('+10 minutes');
});

it('starts pending and unpaid, with the first row of its history', function (): void {
    $history = $this->order->history();

    expect($this->order->id())->toBeNull()
        ->and($this->order->status())->toBe(OrderStatus::Pending)
        ->and($this->order->paymentStatus())->toBe(PaymentStatus::Unpaid)
        ->and($this->order->placedAt())->toEqual($this->now)
        ->and($this->order->cancelledReason())->toBeNull()
        ->and($this->order->totals()->total->poisha())->toBe(98_000)
        ->and($history)->toHaveCount(1)
        ->and($history[0]->from)->toBeNull()
        ->and($history[0]->to)->toBe(OrderStatus::Pending)
        ->and($history[0]->changedBy)->toBe(7);
});

it('announces once that it was placed', function (): void {
    $events = $this->order->releaseEvents();

    expect($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(OrderPlaced::class)
        ->and($events[0]->number->value())->toBe('PZ-7K4M2Q')
        ->and($events[0]->userId)->toBe(7)
        ->and($events[0]->total->poisha())->toBe(98_000)
        ->and($this->order->releaseEvents())->toBe([]);
});

it('needs lines, and a subtotal that is their sum', function (): void {
    expect(fn () => ($this->place)([], 0))->toThrow(OrderRejected::class, 'at least one item')
        ->and(fn () => ($this->place)([$this->line], 899))->toThrow(OrderRejected::class, 'sum of its lines');
});

it('works out the total of a line', function (): void {
    expect($this->line->lineTotal()->poisha())->toBe(90_000);
});

it('takes the next step, with a history row and an event', function (): void {
    $this->order->releaseEvents();
    $this->order->changeStatus(OrderStatus::Confirmed, ' Called the customer ', 3, $this->later);

    $row = $this->order->history()[1];
    $events = $this->order->releaseEvents();

    expect($this->order->status())->toBe(OrderStatus::Confirmed)
        ->and($row->from)->toBe(OrderStatus::Pending)
        ->and($row->to)->toBe(OrderStatus::Confirmed)
        ->and($row->note)->toBe('Called the customer')
        ->and($row->changedBy)->toBe(3)
        ->and($row->at)->toEqual($this->later)
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(OrderStatusChanged::class)
        ->and($events[0]->to)->toBe(OrderStatus::Confirmed);
});

it('refuses a step that is not next and stays as it was', function (OrderStatus $new): void {
    $this->order->releaseEvents();

    expect(fn () => $this->order->changeStatus($new, '', 3, $this->later))->toThrow(InvalidStatusChange::class)
        ->and($this->order->status())->toBe(OrderStatus::Pending)
        ->and($this->order->history())->toHaveCount(1)
        ->and($this->order->releaseEvents())->toBe([]);
})->with([
    'the same' => [OrderStatus::Pending],
    'two steps' => [OrderStatus::Preparing],
    'of a pickup' => [OrderStatus::ReadyForPickup],
    'the end' => [OrderStatus::Delivered],
    'cancelled, without a reason' => [OrderStatus::Cancelled],
]);

it('can be cancelled with a reason, with one event only', function (): void {
    $this->order->releaseEvents();
    $this->order->cancel('  Customer called  ', 3, $this->later);

    $events = $this->order->releaseEvents();

    expect($this->order->status())->toBe(OrderStatus::Cancelled)
        ->and($this->order->cancelledReason())->toBe('Customer called')
        ->and($this->order->history()[1]->note)->toBe('Customer called')
        ->and($events)->toHaveCount(1)
        ->and($events[0])->toBeInstanceOf(OrderCancelled::class)
        ->and($events[0]->reason)->toBe('Customer called');
});

it('needs a reason that fits', function (string $reason): void {
    expect(fn () => $this->order->cancel($reason, 3, $this->later))->toThrow(ValidationFailed::class)
        ->and($this->order->status())->toBe(OrderStatus::Pending);
})->with(['empty' => ' ', 'too long' => str_repeat('x', 501)]);

it('refuses a note that is too long', function (): void {
    expect(fn () => $this->order->changeStatus(OrderStatus::Confirmed, str_repeat('x', 501), 3, $this->later))->toThrow(ValidationFailed::class)
        ->and($this->order->status())->toBe(OrderStatus::Pending);
});

it('stays finished', function (): void {
    foreach ([OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OutForDelivery, OrderStatus::Delivered] as $status) {
        $this->order->changeStatus($status, '', 3, $this->later);
    }

    expect(fn () => $this->order->cancel('Too late', 3, $this->later))->toThrow(InvalidStatusChange::class)
        ->and($this->order->status())->toBe(OrderStatus::Delivered)
        ->and($this->order->cancelledReason())->toBeNull()
        ->and($this->order->history())->toHaveCount(5);
});

it('accepts only a proper one-time key', function (string $key, bool $isValid): void {
    $make = fn () => IdempotencyKey::fromString($key);

    $isValid ? expect($make()->value())->toBe($key) : expect($make)->toThrow(InvalidValue::class);
})->with([
    'a uuid' => ['9b2f6d0e-3c1a-4f7e-8d55-0a1b2c3d4e5f', true],
    'empty' => ['', false],
    'too short' => ['012345678901234', false],
    'too long' => [str_repeat('a', 65), false],
    'odd characters' => ['0123456789abcde;', false],
    'a line end' => ["0123456789abcdef\n", false],
]);

it('is paid when a cash order is delivered, and not before', function (): void {
    foreach ([OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OutForDelivery] as $status) {
        $this->order->changeStatus($status, '', 3, $this->later);
        expect($this->order->paymentStatus())->toBe(PaymentStatus::Unpaid);
    }

    $this->order->changeStatus(OrderStatus::Delivered, '', 3, $this->later);

    expect($this->order->paymentStatus())->toBe(PaymentStatus::Paid);
});

it('stays unpaid when it is cancelled', function (): void {
    $this->order->cancel('Out of dough', 3, $this->later);

    expect($this->order->paymentStatus())->toBe(PaymentStatus::Unpaid);
});
