<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\KitchenStation as KitchenStationModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\Repositories\SettingsRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Content\Infrastructure\Persistence\Repositories\CachedLocationRepository;
use App\Modules\Content\Infrastructure\Persistence\Repositories\CachedSettingsRepository;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Customization\Domain\Repositories\ProductOptionGroupRepository;
use App\Modules\Customization\Domain\ValueObjects\SelectionRules;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\DeliveryZoneOption;
use App\Modules\Ordering\Application\DTOs\PlacedOrder;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\Ports\BranchSchedule;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\Ports\CustomerProfiles;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Application\UseCases\Checkout\PlaceOrder;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Events\OrderPlaced;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/*
| The whole way with the real cart, menu, branches and database. Thursday 12:00, Gulshan is open from
| 11:00 to 23:00. Margherita ৳450 with a stuffed crust (+৳150), made in the oven in 25 minutes.
| Banani: ৳80 delivery, minimum ৳300.
*/
beforeEach(function (): void {
    Cache::forget(CachedLocationRepository::CACHE_KEY);
    Cache::forget(CachedSettingsRepository::CACHE_KEY);
    $this->clock = FrozenClock::at('2026-11-26 12:00');
    $this->app->instance(Clock::class, $this->clock);
    $this->actingAs($this->user = User::factory()->create());

    $category = CategoryModel::factory()->for(KitchenStationModel::factory()->create(['name' => 'Oven']))->create();
    $this->pizza = ProductModel::factory()->for($category)
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => 'Medium', 'price' => 45_000]), 'variants')
        ->create(['name' => 'Margherita', 'lead_time_minutes' => 25]);

    $groups = app(OptionGroupRepository::class);
    $crust = OptionGroup::create('Crusts', 'Crust', SortOrder::first());
    $crust->addOption(Option::withFlatPrice('Stuffed', Money::fromTaka('150'), SortOrder::first()));
    $crustId = $groups->save($crust);
    $stuffedId = $groups->find($crustId)->options()[0]->id();
    app(ProductOptionGroupRepository::class)->save(ProductOptionGroup::attach($this->pizza->id, $crustId, SelectionRules::exactlyOne(), SortOrder::first()));

    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $this->branch = fn (string $name, bool $isActive = true, bool $hasPickup = true): int => app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput($name, 'Road 11', '', '16247', '', '', '', $hasPickup), OpeningHours::fromWeek($everyDay), $isActive, SortOrder::first(),
    ));
    $this->zone = fn (int $locationId, string $name = 'Banani', bool $isActive = true): int => app(DeliveryZoneRepository::class)->save(
        DeliveryZone::create(DeliveryZoneDetails::fromInput($name, $locationId, '80', '300'), $isActive, SortOrder::first()),
    );
    $this->locationId = ($this->branch)('Gulshan');
    $this->zoneId = ($this->zone)($this->locationId);

    $this->addPizza = fn (int $quantity = 1) => app(AddStandardItem::class)->handle(
        new AddStandardItemInput($this->pizza->id, $this->pizza->variants()->firstOrFail()->id, [$crustId => [$stuffedId]], 'less spicy', $quantity),
    );
    $this->place = fn (int $seenTaka, string $key = 'checkout-key-00001'): PlacedOrder => app(PlaceOrder::class)->handle(new PlaceOrderInput(
        $key, $this->user->id, new CheckoutChoices(OrderType::Delivery, null, $this->zoneId, 'asap'),
        'Rahim', '01712345678', '', 'House 5', '', PaymentMethod::CashOnDelivery, Money::fromTaka($seenTaka),
    ));
});

it('turns the cart into an order, empties the cart and tells the others', function (): void {
    Event::fake([OrderPlaced::class]);
    ($this->addPizza)(2);

    $placed = ($this->place)(1280);
    $order = app(OrderRepository::class)->findByNumber(OrderNumber::fromString($placed->number));
    $line = $order->lines()[0];

    expect($placed->isNew)->toBeTrue()
        ->and($order->userId())->toBe($this->user->id)
        ->and($order->fulfilment()->locationName)->toBe('Gulshan')
        ->and($order->totals()->total->poisha())->toBe(128_000)
        ->and($line->kitchenStation())->toBe('Oven')
        ->and($line->options()[0]->name)->toBe('Stuffed')
        ->and($line->note())->toBe('less spicy')
        ->and($line->unitPrice()->poisha())->toBe(60_000)
        ->and(app(CartReader::class)->isEmpty())->toBeTrue();
    Event::assertDispatchedTimes(OrderPlaced::class, 1);
});

it('keeps the order as it was when the menu changes', function (): void {
    ($this->addPizza)();
    $number = OrderNumber::fromString(($this->place)(680)->number);

    $this->pizza->update(['name' => 'Margherita Speciale']);
    $this->pizza->variants()->firstOrFail()->update(['price' => 99_000, 'label' => 'Middle']);

    $order = app(OrderRepository::class)->findByNumber($number);

    expect($order->lines()[0]->productName())->toBe('Margherita')
        ->and($order->lines()[0]->variantLabel())->toBe('Medium')
        ->and($order->totals()->total->poisha())->toBe(68_000);
});

it('makes one order of a double click', function (): void {
    ($this->addPizza)();

    $first = ($this->place)(680);
    $second = ($this->place)(680);

    expect($second->isNew)->toBeFalse()
        ->and($second->number)->toBe($first->number);
    $this->assertDatabaseCount('orders', 1);
});

it('locks the cart before it looks for the one-time key', function (): void {
    ($this->addPizza)();
    DB::enableQueryLog();
    ($this->place)(680);

    $queries = array_column(DB::getQueryLog(), 'query');
    $position = fn (string $text): int => (int) array_key_first(array_filter($queries, fn (string $query): bool => str_contains($query, $text)));

    expect($queries[$position('for update')])->toContain('carts')
        ->and($position('for update'))->toBeLessThan($position('idempotency_key'));
});

it('saves nothing when the order is refused', function (): void {
    ($this->addPizza)();
    $this->pizza->variants()->firstOrFail()->update(['price' => 50_000]); // meanwhile

    expect(fn () => ($this->place)(680))->toThrow(ValidationFailed::class)
        ->and(app(CartReader::class)->isEmpty())->toBeFalse();
    $this->assertDatabaseCount('orders', 0);
});

it('reads the cart with kitchen station and lead time, also when a product is gone', function (): void {
    expect(app(CartReader::class)->isEmpty())->toBeTrue()
        ->and(app(CartReader::class)->read()->isEmpty())->toBeTrue();

    ($this->addPizza)();
    $line = app(CartReader::class)->read()->lines[0];

    expect(app(CartReader::class)->isEmpty())->toBeFalse()
        ->and($line->kitchenStation)->toBe('Oven')
        ->and($line->leadMinutes)->toBe(25)
        ->and($line->unitPrice?->poisha())->toBe(60_000);

    $this->pizza->delete();
    $cart = app(CartReader::class)->read();

    expect($cart->hasUnavailableLines())->toBeTrue()
        ->and($cart->lines[0]->problem)->not->toBeEmpty();
});

it('gives the opening periods of an active branch', function (): void {
    $schedule = app(BranchSchedule::class);
    $now = $this->clock->now();
    $plan = $schedule->plan($this->locationId, $now, $now->modify('+2 days'));

    expect($plan->isOpenAt($now))->toBeTrue()
        ->and($plan->isOpenThroughout($now, $now->modify('+10 hours')))->toBeTrue()
        ->and($plan->isOpenAt($now->modify('+11 hours')))->toBeFalse()
        ->and($plan->nextOpenMoment($now->modify('+11 hours'))?->format('Y-m-d H:i'))->toBe('2026-11-27 11:00');

    foreach ([($this->branch)('Off', isActive: false), 424242] as $closed) {
        expect($schedule->plan($closed, $now, $now->modify('+2 days'))->nextOpenMoment($now))->toBeNull();
    }
});

it('reads the settings of the checkout', function (): void {
    app(SettingsRepository::class)->save(['store_open' => '0', 'vat_percentage' => '7.50', 'prices_include_vat' => '0']);
    $settings = app(SettingsReader::class)->checkout();

    expect($settings->isStoreOpen)->toBeFalse()
        ->and($settings->vatRule->percentage->basisPoints())->toBe(750)
        ->and($settings->vatRule->pricesIncludeVat)->toBeFalse();
});

it('offers only zones and branches that can be used', function (): void {
    $noPickup = ($this->branch)('Dhanmondi', hasPickup: false);
    $off = ($this->branch)('Uttara', isActive: false);
    ($this->zone)($noPickup, 'Mohammadpur');
    ($this->zone)($this->locationId, 'Switched off', isActive: false);
    ($this->zone)($off, 'Branch is off');
    app(DeliveryZoneRepository::class)->delete(($this->zone)($this->locationId, 'In the Trash'));

    $options = app(CheckoutOptionsQuery::class)->current();

    expect(array_map(fn (DeliveryZoneOption $zone): string => $zone->name, $options->zones))->toBe(['Banani', 'Mohammadpur'])
        ->and($options->zones[0]->fee->poisha())->toBe(8_000)
        ->and($options->zones[0]->minimumOrder->poisha())->toBe(30_000)
        ->and(array_map(fn (Branch $branch): string => $branch->name.', '.$branch->address, $options->pickupBranches))->toBe(['Gulshan, Road 11']);
});

it('knows the contact details of an account', function (): void {
    $staff = User::factory()->staff()->create(); // no phone
    $profiles = app(CustomerProfiles::class);

    expect($profiles->find($this->user->id)?->phone)->toBe($this->user->phone)
        ->and($profiles->find($this->user->id)?->email)->toBe($this->user->email)
        ->and($profiles->find($staff->id)?->phone)->toBe('')
        ->and($profiles->find(424242))->toBeNull();
});
