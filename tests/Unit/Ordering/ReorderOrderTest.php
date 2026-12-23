<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\CustomerOrderInput;
use App\Modules\Ordering\Application\Ports\CartWriter;
use App\Modules\Ordering\Application\UseCases\Orders\ReorderOrder;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Tests\Unit\Ordering\Fakes\InMemoryOrderRepository;
use Tests\Unit\Ordering\Fakes\SampleOrder;

/*
| Order PZ-222222 of customer 1: 2 Margherita (product 10), 1 Fries (product 11, sold out now)
| and 1 Old Pie from before the ids were saved.
*/
beforeEach(function (): void {
    $this->cart = new class implements CartWriter
    {
        /** @var list<array<int, mixed>> */
        public array $added = [];

        public function add(int $productId, LineChoice $choice, ?string $note, int $quantity): ?string
        {
            if ($productId === 11) {
                return 'Sold out right now.';
            }

            $this->added[] = [$productId, $choice->variantId, $choice->options, $note, $quantity];

            return null;
        }

        public function addCombo(int $comboId, array $items, ?string $note, int $quantity): ?string
        {
            if ($comboId === 91) {
                return 'This offer is over.';
            }

            $this->added[] = [$comboId, $items, $note, $quantity];

            return null;
        }
    };
    $orders = new InMemoryOrderRepository;
    $line = fn (int $productId, string $name, int $quantity, ?string $note, ?LineChoice $choice): OrderLine => OrderLine::standard($productId, $name, 'Medium', 'Oven', [], $note, Money::fromTaka(100), Quantity::of($quantity), $choice);
    $this->orders = $orders;
    $orders->save(Order::place(
        OrderNumber::fromString('PZ-222222'), IdempotencyKey::fromString('checkout-key-00001'), 1,
        CustomerDetails::fromInput('Rahim', '01712345678', ''),
        FulfilmentDetails::reconstitute(OrderType::Pickup, null, 'Gulshan', null, null, null, null, null), null,
        [$line(10, 'Margherita', 2, 'less spicy', new LineChoice(20, [5 => [12, 14]])), $line(11, 'Fries', 1, null, new LineChoice(21, [])), $line(12, 'Old Pie', 1, null, null)],
        OrderTotals::of(Money::fromTaka(400), Money::zero(), Money::zero(), Money::zero(), true),
        PaymentMethod::CashOnDelivery, new DateTimeImmutable('2026-11-26 12:00'),
    ));
    $this->reorder = fn (int $userId, string $number) => (new ReorderOrder($orders, $this->cart))->handle(new CustomerOrderInput($userId, $number));
});

it('adds what can be ordered with the same choices, and reports the rest', function (): void {
    $result = ($this->reorder)(1, 'PZ-222222');

    expect($this->cart->added)->toBe([[10, 20, [5 => [12, 14]], 'less spicy', 2]])
        ->and($result->added)->toBe(1)
        ->and($result->problems)->toBe(['Fries: Sold out right now.', 'Old Pie: Please choose it on the menu.']);
});

it('does not find an order of somebody else, a wrong number or nonsense', function (int $userId, string $number): void {
    expect(fn () => ($this->reorder)($userId, $number))->toThrow(EntityNotFound::class)
        ->and($this->cart->added)->toBe([]);
})->with([[2, 'PZ-222222'], [1, 'PZ-333333'], [1, 'x']]);

it('adds a combo with the same items, and reports one that is over or was deleted for good', function (): void {
    $combo = fn (int $id, string $name): OrderLine => OrderLine::combo($id, $name, SampleOrder::comboItems(), 'no onions', Money::fromTaka(300), Quantity::of(2));
    $deleted = OrderLine::reconstitute(3, OrderLineType::Combo, null, 'Old Deal', '', '', [], null, Money::fromTaka(100), Quantity::of(1), null, SampleOrder::comboItems());
    $this->orders->save(SampleOrder::placed('PZ-333333', userId: 1, lines: [$combo(90, 'Family Combo'), $combo(91, 'Eid Combo'), $deleted]));

    $result = ($this->reorder)(1, 'PZ-333333');

    expect($this->cart->added)->toEqual([[90, SampleOrder::comboItems(), 'no onions', 2]])
        ->and($result->problems)->toBe(['Eid Combo: This offer is over.', 'Old Deal: Please choose it on the menu.']);
});
