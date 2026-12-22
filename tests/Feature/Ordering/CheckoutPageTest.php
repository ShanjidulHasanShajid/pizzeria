<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Cart\Application\UseCases\ClearCart;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Content\Infrastructure\Persistence\Repositories\CachedLocationRepository;
use App\Modules\Content\Infrastructure\Persistence\Repositories\CachedSettingsRepository;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Presentation\Livewire\CheckoutPage;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

/*
| Thursday 12:00. Gulshan is open every day from 11:00 to 23:00 and delivers to Banani (৳80, minimum ৳300).
| The item in the cart takes 20 minutes.
*/
beforeEach(function (): void {
    Cache::forget(CachedLocationRepository::CACHE_KEY);
    Cache::forget(CachedSettingsRepository::CACHE_KEY);
    $this->clock = FrozenClock::at('2026-11-26 12:00');
    $this->app->instance(Clock::class, $this->clock);

    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $this->locationId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
    ));
    $this->zoneId = app(DeliveryZoneRepository::class)->save(
        DeliveryZone::create(DeliveryZoneDetails::fromInput('Banani', $this->locationId, '80', '300'), true, SortOrder::first()),
    );
    $this->fillCart = function (): void {
        $product = ProductModel::factory()->create(['lead_time_minutes' => 20]);
        app(AddStandardItem::class)->handle(new AddStandardItemInput($product->id, $product->variants()->firstOrFail()->id));
    };
    $this->page = function () {
        ($this->fillCart)();

        return Livewire::test(CheckoutPage::class);
    };
});

it('sends a visitor with an empty cart to the cart', function (): void {
    $this->get('/checkout')->assertRedirect(route('cart.show'));
});

it('is open for guests and left alone by search engines', function (): void {
    ($this->fillCart)();

    $this->get('/checkout')->assertOk()
        ->assertSee('noindex')
        ->assertSeeLivewire(CheckoutPage::class);
});

it('starts empty for a guest and filled in for a customer', function (): void {
    ($this->page)()->assertSet('name', '')->assertSet('phone', '')->assertSet('email', '');

    $user = User::factory()->create();
    $this->actingAs($user);
    ($this->page)()->assertSet('name', $user->name)->assertSet('phone', $user->phone)->assertSet('email', $user->email);
});

it('asks for zone and address for a delivery, and for a branch for a pickup', function (): void {
    ($this->page)()
        ->assertSee('Banani (delivery ৳80, minimum order ৳300)')
        ->assertSee('House, road, floor and flat.')
        ->assertSee('Choose your delivery zone first.')
        ->assertSee('Cash on delivery')
        ->set('type', 'pickup')
        ->assertDontSee('Banani')
        ->assertDontSee('House, road, floor and flat.')
        ->assertSee('Gulshan, Road 11')
        ->assertSee('Choose a branch first.')
        ->assertSee('Cash at pickup');
});

it('suggests as soon as possible when the kitchen can start now', function (): void {
    ($this->page)()
        ->assertSet('when', '')
        ->set('zoneId', (string) $this->zoneId)
        ->assertSet('when', 'asap')
        ->assertSee('Ready from about Today, 12:20 PM');
});

it('offers the first time after the opening while the branch is closed', function (): void {
    $this->clock->advance('+11 hours 30 minutes'); // 23:30

    ($this->page)()
        ->set('type', 'pickup')
        ->set('locationId', (string) $this->locationId)
        ->assertSet('when', 'later')
        ->assertSet('day', '2026-11-27')
        ->assertSet('slot', '')
        ->assertSee('Not possible right now. The first time is about Tomorrow, 11:20 AM.')
        ->assertSee('11:30 AM')
        ->assertDontSee('11:00 AM')
        ->assertDontSee('We cannot make your order right now');
});

it('lets the customer choose a day and a time', function (): void {
    ($this->page)()
        ->set('zoneId', (string) $this->zoneId)
        ->set('when', 'later')
        ->assertSet('day', '2026-11-26')
        ->assertSee('Tomorrow')
        ->assertSee('Wednesday, 2 December')
        ->assertDontSee('Thursday, 3 December')
        ->set('slot', '18:30')
        ->assertDontSee('not possible any more')
        ->set('day', '2026-11-28')
        ->assertSet('slot', '');
});

it('says so when a chosen time has become too early', function (): void {
    $page = ($this->page)()->set('zoneId', (string) $this->zoneId)->set('when', 'later')->set('slot', '12:30');
    $this->clock->advance('+15 minutes');

    $page->call('$refresh')
        ->assertSet('slot', '12:30')
        ->assertSee('This time is not possible any more. Choose another one.');
});

it('never moves a chosen time to another day by itself', function (): void {
    $page = ($this->page)()->set('zoneId', (string) $this->zoneId)->set('when', 'later')->set('slot', '18:30');
    $this->clock->advance('+13 hours'); // Friday 01:00

    $page->call('$refresh')->assertSet('day', '2026-11-27')->assertSet('slot', '');
});

it('says so when the zone is switched off meanwhile', function (): void {
    $page = ($this->page)()->set('zoneId', (string) $this->zoneId);
    $zones = app(DeliveryZoneRepository::class);
    $zone = $zones->find($this->zoneId);
    $zone->toggle();
    $zones->save($zone);

    $page->call('$refresh')->assertOk()->assertSee('We do not deliver at the moment.');
});

it('starts with pickup when there is no delivery zone', function (): void {
    app(DeliveryZoneRepository::class)->delete($this->zoneId);

    ($this->page)()
        ->assertSet('type', 'pickup')
        ->set('type', 'delivery')
        ->assertSee('We do not deliver at the moment.');
});

it('ignores nonsense from the browser', function (): void {
    ($this->page)()
        ->set('type', 'drone')
        ->set('zoneId', '1 or 1=1')
        ->set('when', 'yesterday')
        ->set('day', 'x')
        ->set('slot', '99:99')
        ->assertOk()
        ->assertSee('Choose your delivery zone first.')
        ->set('zoneId', (string) $this->zoneId)
        ->assertSet('when', 'asap');
});

it('shows an empty cart that was emptied in another tab', function (): void {
    $page = ($this->page)();
    app(ClearCart::class)->handle();

    $page->call('$refresh')->assertSee('Your cart is empty')->assertDontSee('Delivery or pickup');
});
