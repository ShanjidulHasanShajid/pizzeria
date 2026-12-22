<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Content\Infrastructure\Persistence\Repositories\CachedLocationRepository;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Application\Queries\OrderTrackingQuery;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\CustomerDetails;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Domain\ValueObjects\FulfilmentDetails;
use App\Modules\Ordering\Domain\ValueObjects\GiftDetails;
use App\Modules\Ordering\Domain\ValueObjects\IdempotencyKey;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Domain\ValueObjects\OrderTotals;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;

/*
| An order of Thursday 12:00: 2 Margherita with a thin crust (৳450 each) and ৳80 delivery to Banani.
*/
beforeEach(function (): void {
    Cache::forget(CachedLocationRepository::CACHE_KEY);
    $this->orders = app(OrderRepository::class);
    $this->zones = app(DeliveryZoneRepository::class);
    $this->locations = app(LocationRepository::class);
    $this->user = User::factory()->create();
    $this->product = ProductModel::factory()->create();
    $this->locationId = $this->locations->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::alwaysClosed(), true, SortOrder::first(),
    ));
    $this->zoneId = $this->zones->save(DeliveryZone::create(DeliveryZoneDetails::fromInput('Banani', $this->locationId, '80', '300'), true, SortOrder::first()));
    $this->now = new DateTimeImmutable('2026-11-26 12:00:00', new DateTimeZone('Asia/Dhaka'));

    $this->order = fn (string $number = 'PZ-222222', string $key = 'checkout-key-00001', ?FulfilmentDetails $fulfilment = null, ?GiftDetails $gift = null): Order => Order::place(
        OrderNumber::fromString($number),
        IdempotencyKey::fromString($key),
        $this->user->id,
        CustomerDetails::fromInput('Rahim', '01712345678', 'rahim@example.com'),
        $fulfilment ?? FulfilmentDetails::delivery($this->locationId, 'Gulshan', $this->zoneId, 'Banani', "House 5\nRoad 11", $this->now->modify('+6 hours'), 'Ring twice'),
        $gift,
        [OrderLine::standard($this->product->id, 'Margherita', 'Medium', 'Oven', [new OrderLineOption('Crust', 'Thin', Money::fromTaka(50))], 'less spicy', Money::fromTaka(450), Quantity::of(2))],
        OrderTotals::of(Money::fromTaka(900), Money::zero(), Money::fromTaka(80), Money::fromTaka(10), true),
        PaymentMethod::CashOnDelivery,
        $this->now,
    );
});

it('saves a delivery and gives back every field', function (): void {
    $id = $this->orders->save(($this->order)());
    $order = $this->orders->find($id);
    $line = $order->lines()[0];

    expect($order->id())->toBe($id)
        ->and($order->number()->value())->toBe('PZ-222222')
        ->and($order->idempotencyKey()->value())->toBe('checkout-key-00001')
        ->and($order->userId())->toBe($this->user->id)
        ->and($order->customer())->toEqual(CustomerDetails::fromInput('Rahim', '01712345678', 'rahim@example.com'))
        ->and($order->fulfilment()->locationId)->toBe($this->locationId)
        ->and($order->fulfilment()->locationName)->toBe('Gulshan')
        ->and($order->fulfilment()->zoneId)->toBe($this->zoneId)
        ->and($order->fulfilment()->zoneName)->toBe('Banani')
        ->and($order->fulfilment()->address)->toBe("House 5\nRoad 11")
        ->and($order->fulfilment()->scheduledAt?->format('Y-m-d H:i:s P'))->toBe('2026-11-26 18:00:00 +06:00')
        ->and($order->fulfilment()->notes)->toBe('Ring twice')
        ->and($order->gift())->toBeNull()
        ->and($order->totals())->toEqual(OrderTotals::of(Money::fromTaka(900), Money::zero(), Money::fromTaka(80), Money::fromTaka(10), true))
        ->and($order->status())->toBe(OrderStatus::Pending)
        ->and($order->paymentMethod())->toBe(PaymentMethod::CashOnDelivery)
        ->and($order->paymentStatus())->toBe(PaymentStatus::Unpaid)
        ->and($order->placedAt()->format('Y-m-d H:i:s P'))->toBe('2026-11-26 12:00:00 +06:00')
        ->and($order->lines())->toHaveCount(1)
        ->and($line->id())->not->toBeNull()
        ->and($line->productId())->toBe($this->product->id)
        ->and($line->productName())->toBe('Margherita')
        ->and($line->variantLabel())->toBe('Medium')
        ->and($line->kitchenStation())->toBe('Oven')
        ->and($line->options())->toEqual([new OrderLineOption('Crust', 'Thin', Money::fromTaka(50))])
        ->and($line->note())->toBe('less spicy')
        ->and($line->lineTotal()->poisha())->toBe(90_000);
    $this->assertDatabaseHas('order_lines', ['order_id' => $id, 'unit_price' => 45_000, 'quantity' => 2, 'line_total' => 90_000]);
});

it('saves a pickup as soon as possible, without zone, address and notes', function (): void {
    $order = $this->orders->find($this->orders->save(($this->order)(fulfilment: FulfilmentDetails::pickup($this->locationId, 'Gulshan', null, ''))));

    expect($order->fulfilment())->toEqual(FulfilmentDetails::pickup($this->locationId, 'Gulshan', null, ''));
});

it('saves for whom a gift is', function (): void {
    $gift = GiftDetails::fromInput('Karim', '01812345678', 'Happy birthday');

    expect($this->orders->find($this->orders->save(($this->order)(gift: $gift)))->gift())->toEqual($gift);
});

it('finds an order by its number and by its one-time key', function (): void {
    $id = $this->orders->save(($this->order)());

    expect($this->orders->findByNumber(OrderNumber::fromString('PZ-222222'))?->id())->toBe($id)
        ->and($this->orders->findByNumber(OrderNumber::fromString('PZ-333333')))->toBeNull()
        ->and($this->orders->findByIdempotencyKey(IdempotencyKey::fromString('checkout-key-00001'))?->id())->toBe($id)
        ->and($this->orders->findByIdempotencyKey(IdempotencyKey::fromString('checkout-key-00002')))->toBeNull()
        ->and($this->orders->find(424242))->toBeNull();
});

it('adds the new steps to the history and keeps the old ones', function (): void {
    $id = $this->orders->save(($this->order)());

    $order = $this->orders->find($id);
    $order->changeStatus(OrderStatus::Confirmed, 'Called back', $this->user->id, $this->now->modify('+5 minutes'));
    $this->orders->save($order);
    $order = $this->orders->find($id);
    $order->cancel('Out of dough', null, $this->now->modify('+9 minutes'));
    expect($this->orders->save($order))->toBe($id);

    $saved = $this->orders->find($id);
    [$placed, $confirmed, $cancelled] = $saved->history();

    expect($saved->status())->toBe(OrderStatus::Cancelled)
        ->and($saved->cancelledReason())->toBe('Out of dough')
        ->and($saved->history())->toHaveCount(3)
        ->and($placed->from)->toBeNull()
        ->and($confirmed->from)->toBe(OrderStatus::Pending)
        ->and($confirmed->note)->toBe('Called back')
        ->and($confirmed->changedBy)->toBe($this->user->id)
        ->and($confirmed->at->format('H:i'))->toBe('12:05')
        ->and($cancelled->to)->toBe(OrderStatus::Cancelled)
        ->and($cancelled->changedBy)->toBeNull();
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_lines', 1);
});

it('cannot save two orders with one key or one number', function (string $number, string $key): void {
    $this->orders->save(($this->order)());

    expect(fn () => $this->orders->save(($this->order)($number, $key)))->toThrow(UniqueConstraintViolationException::class);
    $this->assertDatabaseCount('orders', 1);
})->with([
    'the same key' => ['PZ-333333', 'checkout-key-00001'],
    'the same number' => ['PZ-222222', 'checkout-key-00002'],
]);

it('stays readable when product, zone, branch and account are deleted for good', function (): void {
    $id = $this->orders->save(($this->order)());

    $this->product->variants()->forceDelete();
    $this->product->forceDelete();
    $this->zones->delete($this->zoneId);
    $this->zones->forceDelete($this->zoneId);
    $this->locations->delete($this->locationId);
    $this->locations->forceDelete($this->locationId);
    $this->user->forceDelete();

    $order = $this->orders->find($id);

    expect($order->lines()[0]->productId())->toBeNull()
        ->and($order->lines()[0]->productName())->toBe('Margherita')
        ->and($order->fulfilment()->zoneId)->toBeNull()
        ->and($order->fulfilment()->zoneName)->toBe('Banani')
        ->and($order->fulfilment()->locationId)->toBeNull()
        ->and($order->fulfilment()->locationName)->toBe('Gulshan')
        ->and($order->userId())->toBeNull()
        ->and($order->customer()->name)->toBe('Rahim');
});

it('tracks an order only with its number and its phone', function (): void {
    $this->orders->save(($this->order)());
    $query = app(OrderTrackingQuery::class);
    $find = fn (string $number, string $phone) => $query->find(OrderNumber::fromString($number), PhoneNumber::fromString($phone));

    expect($find('PZ-222222', '01712345678')?->number)->toBe('PZ-222222')
        ->and($find('PZ-222222', '01712345678')?->lines[0]->options)->toBe(['Crust: Thin'])
        ->and($find('PZ-222222', '01812345678'))->toBeNull()
        ->and($find('PZ-333333', '01712345678'))->toBeNull();
});

it('makes random order numbers', function (): void {
    $generator = app(OrderNumberGenerator::class);
    $numbers = array_map(fn (): string => $generator->next()->value(), range(1, 20));

    expect(array_unique($numbers))->toHaveCount(20)
        ->and($numbers)->each->toMatch('/^PZ-[2-9B-DF-HJKMNP-TV-Z]{6}$/');
});
