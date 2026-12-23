<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use DateTimeImmutable;
use DateTimeZone;

/**
 * A pending order for tests: 2 Margherita (৳450 each, less spicy) from the oven, 1 Fries (৳100) from
 * the fryer and 1 Beef Pie (৳300) from the oven. ৳1,300, with delivery to Banani ৳1,380.
 * It points to no product, branch or zone, so it can be saved without them.
 */
final class SampleOrder
{
    /**
     * @param  ?list<OrderLine>  $lines  other lines; they must cost ৳1,300 together
     */
    public static function placed(
        string $number = 'PZ-7K4M2Q',
        string $at = '2026-11-26 12:00',
        OrderType $type = OrderType::Delivery,
        string $name = 'Rahim',
        string $phone = '01712345678',
        ?int $userId = null,
        ?int $locationId = null,
        ?DateTimeImmutable $scheduledAt = null,
        ?array $lines = null,
        ?GiftDetails $gift = null,
    ): Order {
        $isDelivery = $type === OrderType::Delivery;
        $lines ??= [
            self::line('Margherita', 'Medium', 'Oven', 450, 2, 'less spicy', [
                new OrderLineOption('Crust', 'Thin', Money::fromTaka(50)), new OrderLineOption('Dips', 'Garlic', Money::zero()),
            ]),
            self::line('Fries', 'Large', 'Fryer', 100, 1),
            self::line('Beef Pie', 'Personal', 'Oven', 300, 1),
        ];

        return Order::place(
            OrderNumber::fromString($number),
            IdempotencyKey::fromString('checkout-'.$number),
            $userId,
            CustomerDetails::fromInput($name, $phone, 'rahim@example.com'),
            FulfilmentDetails::reconstitute(
                $type, $locationId, 'Gulshan', null, $isDelivery ? 'Banani' : null, $isDelivery ? "House 5\nRoad 11" : null, $scheduledAt, 'Ring twice',
            ),
            $gift,
            $lines,
            OrderTotals::of(Money::fromTaka(1300), Money::zero(), Money::fromTaka($isDelivery ? 80 : 0), Money::zero(), true),
            PaymentMethod::CashOnDelivery,
            new DateTimeImmutable($at, new DateTimeZone('Asia/Dhaka')),
        );
    }

    /**
     * The same order with 2 Family Combos (৳650 each, no onions) instead. In one of them: 2 Margherita from the
     * oven and 1 Wings (Truffle +৳30, upcharge ৳50) from the fryer.
     */
    public static function withCombo(string $number = 'PZ-7K4M2Q', ?int $userId = null): Order
    {
        return self::placed($number, userId: $userId, lines: [OrderLine::reconstitute(
            1, OrderLineType::Combo, null, 'Family Combo', '', '', [], 'no onions', Money::fromTaka(650), Quantity::of(2), null, self::comboItems(),
        )]);
    }

    /**
     * @return list<OrderComboItem>
     */
    public static function comboItems(): array
    {
        return [
            new OrderComboItem(1, 'Pizzas', 11, 'Margherita', 'Large', 'Oven', 2, Money::zero(), [], []),
            new OrderComboItem(2, 'Sides', 21, 'Wings', '6 pcs', 'Fryer', 1, Money::fromTaka(50), [new OrderLineOption('Flavour', 'Truffle', Money::fromTaka(30))], [5 => [52]]),
        ];
    }

    /**
     * @param  list<OrderLineOption>  $options
     */
    private static function line(string $product, string $variant, string $station, int $taka, int $quantity, ?string $note = null, array $options = []): OrderLine
    {
        return OrderLine::reconstitute(1, OrderLineType::Standard, null, $product, $variant, $station, $options, $note, Money::fromTaka($taka), Quantity::of($quantity));
    }
}
