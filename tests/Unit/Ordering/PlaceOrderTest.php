<?php

declare(strict_types=1);

use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\DTOs\CheckoutCartLine;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\PlacedOrder;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\Services\CheckoutReader;
use App\Modules\Ordering\Application\UseCases\Checkout\PlaceOrder;
use App\Modules\Ordering\Application\UseCases\Checkout\QuoteCheckout;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Events\OrderPlaced;
use App\Modules\Ordering\Domain\Services\CheckoutRules;
use App\Modules\Ordering\Domain\Services\TimeSlots;
use App\Modules\Ordering\Domain\Services\VatCalculator;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Identity\PassThroughTransactionManager;
use Tests\Unit\Ordering\Fakes\CountingOrderNumbers;
use Tests\Unit\Ordering\Fakes\DailySchedule;
use Tests\Unit\Ordering\Fakes\FakeCartReader;
use Tests\Unit\Ordering\Fakes\FixedBranches;
use Tests\Unit\Ordering\Fakes\FixedSettings;
use Tests\Unit\Ordering\Fakes\InMemoryDeliveryZoneRepository;
use Tests\Unit\Ordering\Fakes\InMemoryOrderRepository;
use Tests\Unit\Ordering\Fakes\RecordingPublisher;
use Tests\Unit\Ordering\Fakes\RecordingSavedAddresses;
use Tests\Unit\Ordering\Fakes\SampleOrder;

/*
| Thursday 12:00, every branch is open from 11:00 to 23:00. The cart: 2 Margherita (৳450 each, 20 minutes)
| and 1 Garlic bread (৳120, 10 minutes) = ৳1,020. Zone "Banani": ৳80 fee, minimum ৳300, so the total is ৳1,100.
*/
beforeEach(function (): void {
    $this->clock = FrozenClock::at('2026-11-26 12:00');
    $this->cart = new FakeCartReader;
    $this->settings = new FixedSettings;
    $this->zones = new InMemoryDeliveryZoneRepository;
    $this->orders = new InMemoryOrderRepository;
    $this->publisher = new RecordingPublisher;

    $this->cart->lines = [
        new CheckoutCartLine(10, 'Margherita', 'Medium', 'Oven', [new OrderLineOption('Crust', 'Thin', Money::fromTaka(50))], 'less spicy', 2, Money::fromTaka(450), 20, null),
        new CheckoutCartLine(11, 'Garlic bread', 'Regular', 'Fryer', [], null, 1, Money::fromTaka(120), 10, null),
    ];
    $this->zoneId = $this->zones->save(DeliveryZone::create(DeliveryZoneDetails::fromInput('Banani', 1, '80', '300'), true, SortOrder::first()));

    $reader = new CheckoutReader(
        $this->cart,
        new FixedBranches(new Branch(1, 'Gulshan branch', true, true), new Branch(2, 'Dhanmondi branch', true, false)),
        new DailySchedule, $this->settings, $this->zones, new CheckoutRules, new TimeSlots, new VatCalculator, $this->clock,
    );
    $place = new PlaceOrder($this->cart, $reader, $this->orders, new CountingOrderNumbers, new PassThroughTransactionManager, $this->publisher, $this->clock, $this->addresses = new RecordingSavedAddresses);

    $this->delivery = new CheckoutChoices(OrderType::Delivery, null, $this->zoneId, 'asap');
    $this->quote = fn (CheckoutChoices $choices) => (new QuoteCheckout($reader))->handle($choices);
    $this->place = fn (array $changes = []): PlacedOrder => $place->handle(new PlaceOrderInput(...[
        'idempotencyKey' => 'checkout-key-00001', 'userId' => null, 'choices' => $this->delivery,
        'name' => 'Rahim', 'phone' => '01712 345678', 'email' => '', 'address' => 'House 5, Road 11', 'notes' => '',
        'paymentMethod' => PaymentMethod::CashOnDelivery, 'seenTotal' => Money::fromTaka(1100), ...$changes,
    ]));
    // The errors of a refused order; also makes sure that really nothing happened.
    $this->refused = function (array $changes = []): array {
        try {
            ($this->place)($changes);
        } catch (ValidationFailed $failure) {
            expect($this->orders->orders)->toBe([])
                ->and($this->cart->calls)->not->toContain('clear')
                ->and($this->publisher->events)->toBe([])
                ->and($this->addresses->added)->toBe([]);

            return $failure->errors();
        }

        throw new RuntimeException('This order must be refused.');
    };
    $this->saved = fn (): Order => array_values($this->orders->orders)[0];
});

describe('placing', function (): void {
    it('saves a delivery with copies of everything', function (): void {
        $placed = ($this->place)(['userId' => 7, 'email' => 'Rahim@Example.com', 'notes' => 'Ring twice']);
        $order = ($this->saved)();

        expect($placed->isNew)->toBeTrue()
            ->and($placed->number)->toBe('PZ-222222')
            ->and($order->number()->value())->toBe('PZ-222222')
            ->and($order->userId())->toBe(7)
            ->and($order->customer()->phone->value())->toBe('01712345678')
            ->and($order->customer()->email?->value())->toBe('rahim@example.com')
            ->and($order->fulfilment()->locationName)->toBe('Gulshan branch')
            ->and($order->fulfilment()->zoneName)->toBe('Banani')
            ->and($order->fulfilment()->zoneId)->toBe($this->zoneId)
            ->and($order->fulfilment()->address)->toBe('House 5, Road 11')
            ->and($order->fulfilment()->isAsSoonAsPossible())->toBeTrue()
            ->and($order->fulfilment()->notes)->toBe('Ring twice')
            ->and($order->totals()->subtotal->poisha())->toBe(102_000)
            ->and($order->totals()->deliveryFee->poisha())->toBe(8_000)
            ->and($order->totals()->total->poisha())->toBe(110_000)
            ->and($order->status())->toBe(OrderStatus::Pending)
            ->and($order->placedAt())->toEqual($this->clock->now());
    });

    it('saves the address for a customer who asked for it', function (): void {
        ($this->place)(['userId' => 7, 'saveAddress' => true]);
        ($this->place)(['userId' => 7, 'saveAddress' => true]); // a double click

        expect($this->addresses->added)->toBe([[7, 'House 5, Road 11', $this->zoneId]]);
    });

    it('saves no address for a guest, for a pickup, or when nobody asked', function (Closure $changes): void {
        ($this->place)($changes->call($this));

        expect($this->orders->orders)->toHaveCount(1)->and($this->addresses->added)->toBe([]);
    })->with([
        'guest' => [fn (): array => ['saveAddress' => true]],
        'pickup' => [fn (): array => ['userId' => 7, 'saveAddress' => true, 'choices' => new CheckoutChoices(OrderType::Pickup, 1, $this->zoneId, 'asap'), 'seenTotal' => Money::fromTaka(1020)]],
        'not asked' => [fn (): array => ['userId' => 7]],
    ]);

    it('copies the lines', function (): void {
        ($this->place)();
        [$pizza, $bread] = ($this->saved)()->lines();

        expect($pizza->productId())->toBe(10)
            ->and($pizza->productName())->toBe('Margherita')
            ->and($pizza->variantLabel())->toBe('Medium')
            ->and($pizza->kitchenStation())->toBe('Oven')
            ->and($pizza->options()[0]->name)->toBe('Thin')
            ->and($pizza->note())->toBe('less spicy')
            ->and($pizza->quantity()->value())->toBe(2)
            ->and($pizza->lineTotal()->poisha())->toBe(90_000)
            ->and($bread->unitPrice()->poisha())->toBe(12_000);
    });

    it('locks first, empties the cart and announces the order', function (): void {
        ($this->place)();

        expect($this->cart->calls)->toBe(['lock', 'read', 'clear'])
            ->and($this->publisher->events)->toHaveCount(1)
            ->and($this->publisher->events[0])->toBeInstanceOf(OrderPlaced::class);
    });

    it('saves a pickup without fee, zone and address', function (): void {
        ($this->place)(['choices' => new CheckoutChoices(OrderType::Pickup, 1, $this->zoneId, '2026-11-26 18:30'), 'address' => '', 'seenTotal' => Money::fromTaka(1020)]);
        $order = ($this->saved)();

        expect($order->fulfilment()->type)->toBe(OrderType::Pickup)
            ->and($order->fulfilment()->zoneId)->toBeNull()
            ->and($order->fulfilment()->address)->toBeNull()
            ->and($order->fulfilment()->scheduledAt?->format('Y-m-d H:i'))->toBe('2026-11-26 18:30')
            ->and($order->totals()->deliveryFee->isZero())->toBeTrue()
            ->and($order->totals()->total->poisha())->toBe(102_000);
    });

    it('takes the branch from the zone and not from the form', function (): void {
        ($this->place)(['choices' => new CheckoutChoices(OrderType::Delivery, 2, $this->zoneId, 'asap')]);

        expect(($this->saved)()->fulfilment()->locationId)->toBe(1);
    });

    it('accepts an order for later while the branch is closed', function (): void {
        $this->clock->advance('+12 hours'); // Friday 00:00

        ($this->place)(['choices' => new CheckoutChoices(OrderType::Delivery, null, $this->zoneId, '2026-11-27 11:30')]);

        expect(($this->saved)()->fulfilment()->scheduledAt?->format('Y-m-d H:i'))->toBe('2026-11-27 11:30');
    });

    it('adds VAT on top when the prices do not include it', function (): void {
        $this->settings->vat = '10';
        $this->settings->pricesIncludeVat = false;

        ($this->place)(['seenTotal' => Money::fromTaka(1202)]);

        expect(($this->saved)()->totals()->vat->poisha())->toBe(10_200)
            ->and(($this->saved)()->totals()->total->poisha())->toBe(120_200);
    });
});

describe('the one-time key', function (): void {
    it('makes one order of a double click', function (): void {
        $first = ($this->place)();
        $second = ($this->place)();

        expect($second->isNew)->toBeFalse()
            ->and($second->number)->toBe($first->number)
            ->and($this->orders->orders)->toHaveCount(1)
            ->and($this->publisher->events)->toHaveCount(1);
    });

    it('answers a repeated request even when the shop has closed meanwhile', function (): void {
        $first = ($this->place)();
        $this->settings->isStoreOpen = false;

        expect(($this->place)()->number)->toBe($first->number);
    });

    it('makes two orders of two visits', function (): void {
        $lines = $this->cart->lines;
        ($this->place)();
        $this->cart->lines = $lines;

        expect(($this->place)(['idempotencyKey' => 'checkout-key-00002'])->isNew)->toBeTrue()
            ->and($this->orders->orders)->toHaveCount(2);
    });

    it('refuses a key that is none', function (): void {
        expect(fn () => ($this->place)(['idempotencyKey' => '']))->toThrow(InvalidValue::class)
            ->and($this->cart->calls)->toBe([]);
    });
});

describe('refusing', function (): void {
    it('refuses while the store is closed', function (): void {
        $this->settings->isStoreOpen = false;

        expect(array_keys(($this->refused)()))->toBe(['store']);
    });

    it('refuses below the minimum of the zone', function (): void {
        $this->cart->lines = [$this->cart->lines[1]]; // 120 taka

        expect(($this->refused)()['minimum'][0])->toContain('৳300')->toContain('৳180');
    });

    it('refuses an unavailable line', function (): void {
        $this->cart->lines[] = new CheckoutCartLine(12, 'Old pizza', null, null, [], null, 1, null, 0, 'Sold out right now.');

        expect(array_keys(($this->refused)()))->toBe(['cart']);
    });

    it('refuses an empty cart', function (): void {
        $this->cart->lines = [];

        expect(array_keys(($this->refused)()))->toBe(['cart']);
    });

    it('refuses an unknown zone and a zone that is switched off', function (): void {
        expect(array_keys(($this->refused)(['choices' => new CheckoutChoices(OrderType::Delivery, null, 99, 'asap')])))->toBe(['delivery_zone_id']);

        $zone = $this->zones->find($this->zoneId);
        $zone->toggle();
        $this->zones->save($zone);
        expect(array_keys(($this->refused)()))->toBe(['delivery_zone_id']);
    });

    it('refuses pickup at an unknown branch and at one without pickup', function (int $branchId): void {
        expect(array_keys(($this->refused)(['choices' => new CheckoutChoices(OrderType::Pickup, $branchId, null, 'asap')])))->toBe(['location_id']);
    })->with([99, 2]);

    it('refuses a time that is not offered', function (string $time): void {
        expect(array_keys(($this->refused)(['choices' => new CheckoutChoices(OrderType::Delivery, null, $this->zoneId, $time)])))->toBe(['time']);
    })->with(['none' => '', 'nonsense' => 'now', 'too early' => '2026-11-26 12:00', 'closed' => '2026-11-27 03:00', 'too far' => '2026-12-10 12:00']);

    it('waits for the slowest item', function (): void {
        $this->cart->lines[] = new CheckoutCartLine(13, 'Party tray', 'Whole', 'Oven', [], null, 1, Money::fromTaka(100), 180, null);

        expect(array_keys(($this->refused)(['choices' => new CheckoutChoices(OrderType::Delivery, null, $this->zoneId, '2026-11-26 14:30')])))->toBe(['time']);
        expect(($this->quote)($this->delivery)->times?->slots[0]->format('Y-m-d H:i'))->toBe('2026-11-26 15:00');
    });

    it('lets an item from stock wait for nothing', function (): void {
        $this->cart->lines = [new CheckoutCartLine(13, 'Cake', 'Whole', 'Desserts', [], null, 1, Money::fromTaka(500), 0, null)];

        expect(($this->quote)($this->delivery)->times?->earliest?->format('Y-m-d H:i'))->toBe('2026-11-26 12:00');
    });

    it('reports everything that is wrong together', function (): void {
        $errors = ($this->refused)(['choices' => new CheckoutChoices(OrderType::Delivery, null, null, ''), 'name' => '', 'phone' => '1', 'email' => 'x', 'address' => ' ', 'notes' => str_repeat('x', 501)]);

        expect(array_keys($errors))->toBe(['delivery_zone_id', 'name', 'phone', 'email', 'delivery_address', 'notes']);
    });

    it('refuses when the total is another one than the customer saw', function (int $seenTaka): void {
        expect(array_keys(($this->refused)(['seenTotal' => Money::fromTaka($seenTaka)])))->toBe(['total']);
    })->with(['a forged price' => 1, 'an old price' => 1099]);
});

describe('the preview', function (): void {
    it('shows totals and times and changes nothing', function (): void {
        $quote = ($this->quote)($this->delivery);

        expect($quote->totals->total->poisha())->toBe(110_000)
            ->and($quote->times?->isAsapPossible)->toBeTrue()
            ->and($quote->times?->earliest?->format('H:i'))->toBe('12:20')
            ->and($quote->canBePlaced())->toBeTrue()
            ->and($this->cart->calls)->toBe(['read']);
    });

    it('does not complain about what was not chosen yet', function (): void {
        $quote = ($this->quote)(new CheckoutChoices(OrderType::Delivery, null, null, ''));

        expect($quote->blockingProblems())->toBe([])
            ->and($quote->canBePlaced())->toBeFalse()
            ->and($quote->times)->toBeNull()
            ->and($quote->totals->total->poisha())->toBe(102_000);
    });

    it('complains at once about what stands in the way', function (): void {
        $this->settings->isStoreOpen = false;

        expect(($this->quote)(new CheckoutChoices(OrderType::Pickup, null, null, ''))->blockingProblems()[0]->field)->toBe('store');
    });
});

it('copies a combo with everything in it', function (): void {
    $this->cart->lines = [new CheckoutCartLine(90, 'Family Combo', null, null, [], 'no onions', 2, Money::fromTaka(510), 40, null, null, SampleOrder::comboItems())];

    ($this->place)();
    $line = $this->orders->orders[array_key_first($this->orders->orders)]->lines()[0];

    expect($line->type())->toBe(OrderLineType::Combo)
        ->and($line->productId())->toBe(90)
        ->and($line->productName())->toBe('Family Combo')
        ->and($line->note())->toBe('no onions')
        ->and($line->lineTotal()->poisha())->toBe(102_000)
        ->and($line->comboItems())->toEqual(SampleOrder::comboItems())
        ->and($line->choice())->toBeNull();
});

describe('a gift box', function (): void {
    beforeEach(function (): void {
        $this->cart->lines = [new CheckoutCartLine(90, 'Gift Combo', null, null, [], null, 1, Money::fromTaka(1020), 40, null, null, SampleOrder::comboItems(), true)];
    });

    it('goes to somebody', function (): void {
        ($this->place)(['recipientName' => ' Karim ', 'recipientPhone' => '+880 1812 345678', 'giftMessage' => 'Happy birthday!']);
        $gift = ($this->saved)()->gift();

        expect($gift?->recipientName)->toBe('Karim')
            ->and($gift?->recipientPhone->value())->toBe('01812345678')
            ->and($gift?->message)->toBe('Happy birthday!');
    });

    it('needs no message', function (): void {
        ($this->place)(['recipientName' => 'Karim', 'recipientPhone' => '01812345678']);

        expect(($this->saved)()->gift()?->message)->toBeNull();
    });

    it('is refused without somebody, together with all other problems', function (): void {
        expect(array_keys(($this->refused)(['address' => ''])))->toEqualCanonicalizing(['delivery_address', 'recipient_name', 'recipient_phone'])
            ->and(array_keys(($this->refused)(['recipientName' => 'Karim', 'recipientPhone' => '12345', 'giftMessage' => str_repeat('x', 301)])))
            ->toEqualCanonicalizing(['recipient_phone', 'gift_message']);
    });
});

it('forgets gift fields that are sent without a gift box in the cart', function (): void {
    ($this->place)(['recipientName' => 'Karim', 'recipientPhone' => 'nonsense', 'giftMessage' => 'Hello']);

    expect(($this->saved)()->gift())->toBeNull();
});
