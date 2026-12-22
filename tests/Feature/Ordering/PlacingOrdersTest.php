<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\Repositories\SettingsRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Domain\Entities\DeliveryZone;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Repositories\DeliveryZoneRepository;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\DeliveryZoneDetails;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use App\Modules\Ordering\Presentation\Livewire\CheckoutPage;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

/*
| From the form to the tracking page. Thursday 12:00, Gulshan is open from 11:00 to 23:00.
| 2 Margherita, ৳450 each; Banani: ৳80 delivery, minimum ৳300. Total ৳980.
*/
beforeEach(function (): void {
    Cache::flush(); // locations, settings and the counter of the rate limit; the tests use the array store
    $this->clock = FrozenClock::at('2026-11-26 12:00');
    $this->app->instance(Clock::class, $this->clock);

    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $this->locationId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
    ));
    $this->zoneId = app(DeliveryZoneRepository::class)->save(
        DeliveryZone::create(DeliveryZoneDetails::fromInput('Banani', $this->locationId, '80', '300'), true, SortOrder::first()),
    );
    $this->pizza = ProductModel::factory()
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => 'Medium', 'price' => 45_000]), 'variants')
        ->create(['name' => 'Margherita', 'lead_time_minutes' => 20]);
    $this->addPizza = fn (int $quantity = 2) => app(AddStandardItem::class)->handle(
        new AddStandardItemInput($this->pizza->id, $this->pizza->variants()->firstOrFail()->id, [], 'less spicy', $quantity),
    );
    /** The form, filled in for a delivery. */
    $this->form = fn () => Livewire::test(CheckoutPage::class)
        ->set('name', 'Rahim')
        ->set('phone', '+880 1712-345678')
        ->set('zoneId', (string) $this->zoneId)
        ->set('address', "House 5\nRoad 11");
    $this->orders = app(OrderRepository::class);
    $this->lastOrder = fn () => $this->orders->findByNumber(OrderNumber::fromString(OrderModel::query()->latest('id')->firstOrFail()->order_number));
});

describe('the summary', function (): void {
    it('shows items and totals, and the fee as soon as the zone is known', function (): void {
        ($this->addPizza)();

        Livewire::test(CheckoutPage::class)
            ->assertSeeInOrder(['Your order', '2 × Margherita', '৳900', 'Medium', 'Subtotal', '৳900', 'Delivery', 'Choose your zone', 'Total', '৳900', '(VAT and SD included)', 'Place order'])
            ->set('zoneId', (string) $this->zoneId)
            ->assertSeeHtmlInOrder(['Subtotal', 'Delivery', '৳80', 'Total', '৳980'])
            ->set('type', 'pickup')
            ->assertSeeHtmlInOrder(['Subtotal', '৳900', 'Total', '৳900'])
            ->assertDontSee('৳80');
    });

    it('says how much is missing to the minimum, and takes no order', function (): void {
        $this->pizza->variants()->firstOrFail()->update(['price' => 20_000]);
        ($this->addPizza)(1);

        ($this->form)()
            ->assertSee('The minimum order for Banani is ৳300. Add items for ৳100 more.')
            ->assertSeeHtml('disabled="disabled"')
            ->call('place')
            ->assertNoRedirect()
            ->assertSee('The minimum order for Banani is ৳300.')
            ->set('type', 'pickup')
            ->assertDontSee('The minimum order');
        $this->assertDatabaseCount('orders', 0);
    });

    it('says that the store is closed, and takes no order', function (): void {
        ($this->addPizza)();
        app(SettingsRepository::class)->save(['store_open' => '0']);

        ($this->form)()
            ->assertSee('We are not taking orders at the moment.')
            ->call('place')
            ->assertNoRedirect();
        $this->assertDatabaseCount('orders', 0);
    });

    it('points to an item that sold out meanwhile', function (): void {
        ($this->addPizza)();
        $form = ($this->form)();
        $this->pizza->update(['is_available' => false]);

        $form->call('place')->assertNoRedirect()->assertSee('Some items in your cart cannot be ordered any more.')->assertSee('Open the cart');
        $this->assertDatabaseCount('orders', 0);
    });
});

describe('placing', function (): void {
    it('takes the order of a guest and shows the success page', function (): void {
        ($this->addPizza)();

        ($this->form)()->set('notes', 'Ring twice')->call('place')->assertHasNoErrors()->assertRedirect(route('orders.success'));

        $order = ($this->lastOrder)();
        expect($order->userId())->toBeNull()
            ->and($order->customer()->phone->value())->toBe('01712345678')
            ->and($order->totals()->total->poisha())->toBe(98_000)
            ->and($order->fulfilment()->scheduledAt)->toBeNull()
            ->and(app(CartReader::class)->isEmpty())->toBeTrue();

        $page = fn () => $this->get('/order-success')->assertOk()->assertSee('noindex')->assertSeeInOrder([
            'Thank you, Rahim!', $order->number()->value(), 'Pending', 'Today, 12:00 PM', 'Out for delivery',
            'As soon as possible', 'House 5', 'Banani', 'Cash on delivery', 'Ring twice', '2 × Margherita', 'less spicy', '৳980',
        ]);
        $page();
        $page(); // a refresh shows it again
        $this->get('/checkout')->assertRedirect(route('cart.show'));
    });

    it('takes the order of a customer, for later and to pick up', function (): void {
        $this->actingAs($user = User::factory()->create(['name' => 'Karim']));
        ($this->addPizza)();

        Livewire::test(CheckoutPage::class)
            ->set('type', 'pickup')->set('locationId', (string) $this->locationId)
            ->set('when', 'later')->set('day', '2026-11-27')->set('slot', '18:30')
            ->call('place')->assertRedirect(route('orders.success'));

        $order = ($this->lastOrder)();
        expect($order->userId())->toBe($user->id)
            ->and($order->customer()->name)->toBe('Karim')
            ->and($order->totals()->total->poisha())->toBe(90_000);
        $this->get('/order-success')->assertSee('Tomorrow, 6:30 PM')->assertSee('Pick up at')->assertSee('Gulshan')->assertSee('Ready for pickup');
    });

    it('makes one order of a double click', function (): void {
        ($this->addPizza)();
        $form = ($this->form)();

        $form->call('place')->assertRedirect(route('orders.success'));
        $form->call('place')->assertRedirect(route('orders.success'));

        $this->assertDatabaseCount('orders', 1);
    });

    it('gives every visit its own key', function (): void {
        ($this->addPizza)();
        $first = Livewire::test(CheckoutPage::class)->get('key');

        expect(Livewire::test(CheckoutPage::class)->get('key'))->not->toBe($first);
    });

    it('shows every message at its field, and takes it away when the field changes', function (): void {
        ($this->addPizza)();

        Livewire::test(CheckoutPage::class)
            ->set('phone', '123')
            ->call('place')
            ->assertNoRedirect()
            ->assertHasErrors(['name', 'phone', 'zoneId', 'address'])
            ->assertSee('Your order is not placed yet.')
            ->assertSee('Choose your delivery zone.')
            ->set('zoneId', (string) $this->zoneId)
            ->assertHasNoErrors('zoneId')
            ->assertHasErrors(['name', 'phone', 'address'])
            ->set('type', 'pickup')
            ->assertHasNoErrors('address')
            ->call('place')
            ->assertHasErrors('locationId');
        $this->assertDatabaseCount('orders', 0);
    });

    it('asks again when a price changed after the page was shown', function (): void {
        ($this->addPizza)();
        $form = ($this->form)();
        $this->pizza->variants()->firstOrFail()->update(['price' => 50_000]);

        $form->call('place')->assertHasErrors('total')->assertSee('The total has changed.')->assertSee('৳1,080');
        $this->assertDatabaseCount('orders', 0);

        $form->call('place')->assertRedirect(route('orders.success'));
        expect(($this->lastOrder)()->totals()->total->poisha())->toBe(108_000);
    });

    it('does not let the browser change the total or the key', function (string $property, int|string $value): void {
        ($this->addPizza)();

        expect(fn () => ($this->form)()->set($property, $value))->toThrow(CannotUpdateLockedPropertyException::class);
    })->with([['seenTotal', 1], ['key', 'another-key-0000001']]);

    it('sells an item from stock at once, and not when it is gone', function (): void {
        $this->pizza->update(['name' => 'Celebration Cheesecake', 'lead_time_minutes' => 0]);
        ($this->addPizza)(1);
        $form = ($this->form)()->assertSee('Ready from about Today, 12:00 PM');

        $this->pizza->update(['is_available' => false]);
        $form->call('place')->assertNoRedirect();

        $this->pizza->update(['is_available' => true]);
        $form->call('$refresh')->call('place')->assertRedirect(route('orders.success'));
    });
});

describe('tracking', function (): void {
    beforeEach(function (): void {
        ($this->addPizza)();
        ($this->form)()->call('place')->assertRedirect();
        $this->order = ($this->lastOrder)();
        $this->number = $this->order->number()->value();
        session()->flush(); // another visitor, or the same one next week
    });

    it('sends a visitor without an order to the form', function (): void {
        $this->get('/order-success')->assertRedirect(route('orders.track'));
        $this->get('/track-order')->assertOk()->assertSee('Show my order')->assertSee('noindex');
    });

    it('shows the order for its number and phone, as people type them', function (): void {
        $this->post('/track-order', ['number' => strtolower(substr($this->number, 3)), 'phone' => '+8801712345678'])
            ->assertOk()
            ->assertSeeInOrder(["Order {$this->number}", 'Pending', '2 × Margherita', '৳980'])
            ->assertDontSee('01712345678');
    });

    it('gives the same answer for a wrong number, a wrong phone and nonsense', function (string $number, string $phone): void {
        $this->post('/track-order', ['number' => $number === '' ? $this->number : $number, 'phone' => $phone])
            ->assertRedirect(route('orders.track'))
            ->assertSessionHasErrors(['number' => 'We found no order with this order number and mobile number. Please check both.']);
    })->with([
        'wrong number' => ['PZ-222222', '01712345678'],
        'wrong phone' => ['', '01812345678'],
        'nonsense' => ['%', 'x'],
    ]);

    it('asks for both fields', function (): void {
        $this->post('/track-order', ['number' => ['x']])->assertSessionHasErrors(['number', 'phone']);
    });

    it('shows the way of the order and why it was cancelled', function (): void {
        $this->order->changeStatus(OrderStatus::Confirmed, 'staff only', null, $this->clock->now()->modify('+5 minutes'));
        $this->orders->save($this->order);
        $order = $this->orders->find($this->order->id());
        $order->cancel('The oven is broken', null, $this->clock->now()->modify('+9 minutes'));
        $this->orders->save($order);

        $this->post('/track-order', ['number' => $this->number, 'phone' => '01712345678'])
            ->assertSeeInOrder(['Pending', 'Confirmed', 'Today, 12:05 PM', 'Cancelled', 'Today, 12:09 PM', 'The oven is broken'])
            ->assertDontSee('staff only')
            ->assertDontSee('Preparing');
    });

    it('shows the order as it was when the menu changes', function (): void {
        $this->pizza->update(['name' => 'Something else']);
        $this->pizza->variants()->firstOrFail()->update(['price' => 99_000]);

        $this->post('/track-order', ['number' => $this->number, 'phone' => '01712345678'])->assertSee('2 × Margherita')->assertSee('৳980')->assertDontSee('Something else');
    });

    it('stops somebody who tries many numbers', function (): void {
        for ($try = 0; $try < 10; $try++) {
            $this->post('/track-order', ['number' => 'PZ-222222', 'phone' => '01712345678'])->assertRedirect();
        }

        $this->post('/track-order', ['number' => 'PZ-222222', 'phone' => '01712345678'])->assertTooManyRequests();
        $this->get('/track-order')->assertOk();
    });
});
