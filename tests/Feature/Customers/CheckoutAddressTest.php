<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\UseCases\Addresses\AddAddress;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Infrastructure\Persistence\Models\DeliveryZone as DeliveryZoneModel;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use App\Modules\Ordering\Presentation\Livewire\CheckoutPage;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

/*
| Thursday 12:00, open from 11:00 to 23:00. Zones: Banani (৳80) and Dhanmondi (৳120), no minimum.
| One item of ৳450 is in the cart of a logged-in customer.
*/
beforeEach(function (): void {
    Cache::flush();
    $this->app->instance(Clock::class, FrozenClock::at('2026-11-26 12:00'));
    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $locationId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
    ));
    $zone = fn (string $name, string $fee): int => app(DeliveryZoneRepository::class)->save(
        DeliveryZone::create(DeliveryZoneDetails::fromInput($name, $locationId, $fee, '0'), true, SortOrder::first()),
    );
    $this->banani = $zone('Banani', '80');
    $this->dhanmondi = $zone('Dhanmondi', '120');

    $this->addresses = app(AddressRepository::class);
    $this->save = fn (User $user, string $label, string $address, ?int $zoneId, string $area = ''): string => (string) app(AddAddress::class)->handle(
        new SaveAddressInput(null, $user->id, $label, $address, $area, $zoneId, false),
    );
    $this->page = function () {
        $product = ProductModel::factory()->has(ProductVariantModel::factory()->asDefault()->state(['price' => 45_000]), 'variants')->create();
        app(AddStandardItem::class)->handle(new AddStandardItemInput($product->id, $product->variants()->firstOrFail()->id));

        return Livewire::test(CheckoutPage::class);
    };
    $this->actingAs($this->user = User::factory()->create());
});

it('starts with the default address, so the order needs only one click', function (): void {
    ($this->save)($this->user, 'Home', "House 5\nRoad 11", $this->banani, 'Banani DOHS');

    ($this->page)()
        ->assertSeeInOrder(['Deliver to', 'Home', 'House 5', 'Another address'])
        ->assertSet('zoneId', (string) $this->banani)
        ->assertSee('৳530')
        ->assertDontSee('House, road, floor and flat.')
        ->assertDontSee('Save this address')
        ->call('place')->assertRedirect(route('orders.success'));

    $order = OrderModel::query()->sole();
    expect($order->delivery_address)->toBe("House 5\nRoad 11\nBanani DOHS")->and($order->zone_name)->toBe('Banani');
});

it('changes address, zone and fee together', function (): void {
    ($this->save)($this->user, 'Home', 'House 5', $this->banani);
    $office = ($this->save)($this->user, 'Office', 'Level 7', $this->dhanmondi);

    ($this->page)()
        ->set('addressId', $office)
        ->assertSet('address', 'Level 7')
        ->assertSet('zoneId', (string) $this->dhanmondi)
        ->assertSee('৳570')
        ->set('addressId', 'new')
        ->assertSet('address', '')
        ->assertSee('House, road, floor and flat.')
        ->call('place')->assertHasErrors('address')->assertNoRedirect();
});

it('asks for the zone when the address has none we deliver to', function (): void {
    ($this->save)($this->user, 'Home', 'House 5', $this->banani);
    DeliveryZoneModel::query()->whereKey($this->banani)->update(['is_active' => false]);

    ($this->page)()
        ->assertSet('address', 'House 5')->assertSet('zoneId', '')
        ->call('place')->assertHasErrors('zoneId')
        ->set('zoneId', (string) $this->dhanmondi)
        ->call('place')->assertRedirect(route('orders.success'));
});

it('never gives out the address of another customer', function (string $id): void {
    $theirs = ($this->save)(User::factory()->create(), 'Theirs', 'Secret house', $this->banani);

    ($this->page)()
        ->assertDontSee('Deliver to')
        ->set('addressId', $id === 'theirs' ? $theirs : $id)
        ->assertSet('addressId', 'new')->assertSet('address', '')
        ->assertDontSee('Secret house');
})->with(['theirs', '0', '-1', 'nonsense']);

it('saves a new address when the customer wants it', function (): void {
    ($this->page)()
        ->assertSee('Save this address in my account')
        ->set('zoneId', (string) $this->dhanmondi)->set('address', 'House 9')->set('saveAddress', true)
        ->call('place')->assertRedirect(route('orders.success'));

    $saved = $this->addresses->ofCustomer($this->user->id);
    expect($saved)->toHaveCount(1)
        ->and($saved[0]->details->label)->toBe('Dhanmondi')
        ->and($saved[0]->details->address)->toBe('House 9')
        ->and($saved[0]->details->zoneId)->toBe($this->dhanmondi)
        ->and($saved[0]->isDefault)->toBeTrue();
});

it('saves nothing without the tick', function (): void {
    ($this->page)()->set('zoneId', (string) $this->banani)->set('address', 'House 9')->call('place')->assertRedirect();

    expect($this->addresses->ofCustomer($this->user->id))->toBe([]);
});

it('takes the order also when the address book is full', function (): void {
    for ($i = 1; $i <= 10; $i++) {
        ($this->save)($this->user, "Place {$i}", "House {$i}", $this->banani);
    }

    ($this->page)()
        ->set('addressId', 'new')->assertDontSee('Save this address')
        ->set('address', 'House 99')->set('saveAddress', true)
        ->call('place')->assertRedirect(route('orders.success'));

    $this->assertDatabaseCount('orders', 1);
    expect($this->addresses->ofCustomer($this->user->id))->toHaveCount(10);
});

it('shows guests no address book', function (): void {
    ($this->save)($this->user, 'Home', 'House 5', $this->banani);
    auth()->logout();

    ($this->page)()
        ->assertDontSee('Deliver to')->assertDontSee('Save this address')
        ->set('name', 'Rahim')->set('phone', '01712345678')->set('zoneId', (string) $this->banani)->set('address', 'House 9')->set('saveAddress', true)
        ->call('place')->assertRedirect(route('orders.success'));
    $this->assertDatabaseCount('addresses', 1);
});
