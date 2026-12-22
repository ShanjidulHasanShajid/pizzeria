<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Application\DTOs\TrackOrderInput;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Application\UseCases\Checkout\TrackOrder;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

beforeEach(function (): void {
    $this->order = Order::place(
        OrderNumber::fromString('PZ-7K4M2Q'),
        IdempotencyKey::fromString('0123456789abcdef'),
        null,
        CustomerDetails::fromInput('Rahim', '01712345678', ''),
        FulfilmentDetails::delivery(1, 'Gulshan branch', 2, 'Banani', 'House 5', null, 'Ring twice'),
        null,
        [OrderLine::standard(10, 'Margherita', 'Medium', 'Oven', [new OrderLineOption('Crust', 'Thin', Money::zero())], 'less spicy', Money::fromTaka(450), Quantity::of(2))],
        OrderTotals::of(Money::fromTaka(900), Money::zero(), Money::fromTaka(80), Money::zero(), true),
        PaymentMethod::CashOnDelivery,
        new DateTimeImmutable('2026-11-26 12:00'),
    );
    $orders = new class($this->order) implements OrderTrackingQuery
    {
        public function __construct(private readonly Order $order) {}

        public function find(OrderNumber $number, PhoneNumber $phone): ?TrackedOrder
        {
            return $this->order->number()->equals($number) && $this->order->customer()->phone->equals($phone)
                ? TrackedOrder::fromOrder($this->order)
                : null;
        }
    };
    $this->track = fn (string $number, string $phone): ?TrackedOrder => (new TrackOrder($orders))->handle(new TrackOrderInput($number, $phone));
});

it('finds an order, however the customer types it', function (): void {
    expect(($this->track)('pz 7k4m2q', '+880 1712-345678')?->number)->toBe('PZ-7K4M2Q');
});

it('finds nothing with a wrong number, a wrong phone or nonsense', function (string $number, string $phone): void {
    expect(($this->track)($number, $phone))->toBeNull();
})->with([
    'wrong number' => ['PZ-7K4M2R', '01712345678'],
    'wrong phone' => ['PZ-7K4M2Q', '01712345679'],
    'no number' => ['', '01712345678'],
    'no phone' => ['PZ-7K4M2Q', ''],
    'nonsense' => ['%', "' or 1=1"],
]);

it('shows the customer the order without staff notes', function (): void {
    $this->order->changeStatus(OrderStatus::Confirmed, 'Difficult customer', 3, new DateTimeImmutable('2026-11-26 12:05'));
    $tracked = ($this->track)('PZ-7K4M2Q', '01712345678');

    expect($tracked->status)->toBe(OrderStatus::Confirmed)
        ->and($tracked->lines[0]->productName)->toBe('Margherita')
        ->and($tracked->lines[0]->options)->toBe(['Crust: Thin'])
        ->and($tracked->lines[0]->lineTotal->poisha())->toBe(90_000)
        ->and($tracked->zoneName)->toBe('Banani')
        ->and($tracked->totals->total->poisha())->toBe(98_000)
        ->and(array_keys($tracked->reachedAt))->toBe(['pending', 'confirmed'])
        ->and($tracked->reachedAt['confirmed']->format('H:i'))->toBe('12:05')
        ->and(serialize($tracked))->not->toContain('Difficult customer')
        ->and(serialize($tracked))->not->toContain('01712345678');
});
