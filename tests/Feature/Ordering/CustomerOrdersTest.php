<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Customization\Domain\Repositories\ProductOptionGroupRepository;
use App\Modules\Customization\Domain\ValueObjects\SelectionRules;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\UseCases\Checkout\PlaceOrder;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Infrastructure\Persistence\Models\OrderLine as OrderLineModel;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    Cache::flush();
    $this->app->instance(Clock::class, FrozenClock::at('2026-11-26 12:00'));
    $this->actingAs($this->user = User::factory()->create());
    $this->orders = app(OrderRepository::class);
});

describe('history', function (): void {
    it('lists the own orders, the newest first', function (): void {
        $this->orders->save(SampleOrder::placed('PZ-222222', '2026-11-25 18:00', userId: $this->user->id));
        $this->orders->save(SampleOrder::placed('PZ-333333', userId: $this->user->id));
        $this->orders->save(SampleOrder::placed('PZ-444444', userId: User::factory()->create()->id));
        $this->orders->save(SampleOrder::placed('PZ-555555')); // a guest

        foreach (['/account', '/account/orders'] as $page) {
            $this->get($page)->assertOk()
                ->assertSeeInOrder(['PZ-333333', 'Pending', 'Today, 12:00 PM', '2 × Margherita, 1 × Fries, 1 × Beef Pie', '৳1,380', 'PZ-222222'])
                ->assertDontSee('PZ-444444')->assertDontSee('PZ-555555');
        }
    });

    it('has pages, and the first page of the account shows three', function (): void {
        foreach (range(2, 12) as $i) {
            $this->orders->save(SampleOrder::placed(sprintf('PZ-2222%s%s', intdiv($i, 7) + 2, $i % 7 + 2), userId: $this->user->id));
        }

        expect(substr_count($this->get('/account/orders')->getContent(), 'after:inset-0'))->toBe(10)
            ->and(substr_count($this->get('/account/orders?page=2')->getContent(), 'after:inset-0'))->toBe(1)
            ->and(substr_count($this->get('/account')->getContent(), 'after:inset-0'))->toBe(3);
    });

    it('needs the same number of queries for one order and for ten', function (): void {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/account/orders')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->orders->save(SampleOrder::placed('PZ-222222', userId: $this->user->id));
        $count(); // fills the caches
        $one = $count();

        foreach (range(3, 9) as $i) {
            $this->orders->save(SampleOrder::placed("PZ-22222{$i}", userId: $this->user->id));
        }

        expect($count())->toBe($one);
    });

    it('shows one order as its customer may see it', function (): void {
        $this->orders->save(SampleOrder::placed('PZ-222222', userId: $this->user->id));

        $this->get('/account/orders/PZ-222222')->assertOk()->assertSee('noindex')
            ->assertSeeInOrder(['Order PZ-222222', 'Order again', 'Pending', 'House 5', 'Banani', '2 × Margherita', 'less spicy', '৳1,380']);
    });

    it('answers 404 for an order of somebody else, of a guest, and for nonsense', function (): void {
        $this->orders->save(SampleOrder::placed('PZ-444444', userId: User::factory()->create()->id));
        $this->orders->save(SampleOrder::placed('PZ-555555', phone: (string) $this->user->phone));

        foreach (['PZ-444444', 'PZ-555555', 'PZ-666666', 'nonsense'] as $number) {
            $this->get("/account/orders/{$number}")->assertNotFound();
            $this->post("/account/orders/{$number}/reorder")->assertNotFound();
        }
    });
});

/*
| Placed through the real checkout: 2 Margherita (৳450) with a stuffed crust (+৳150), less spicy,
| and 1 Fries (৳100).
*/
describe('order again', function (): void {
    beforeEach(function (): void {
        $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
        $locationId = app(LocationRepository::class)->save(Location::create(
            LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
        ));
        $product = fn (string $name, int $price): ProductModel => ProductModel::factory()
            ->has(ProductVariantModel::factory()->asDefault()->state(['label' => 'Medium', 'price' => $price]), 'variants')
            ->create(['name' => $name, 'lead_time_minutes' => 20]);
        $this->pizza = $product('Margherita', 45_000);
        $this->fries = $product('Fries', 10_000);

        $crust = OptionGroup::create('Crusts', 'Crust', SortOrder::first());
        $crust->addOption(Option::withFlatPrice('Stuffed', Money::fromTaka(150), SortOrder::first()));
        $crustId = app(OptionGroupRepository::class)->save($crust);
        $stuffedId = app(OptionGroupRepository::class)->find($crustId)->options()[0]->id();
        app(ProductOptionGroupRepository::class)->save(ProductOptionGroup::attach($this->pizza->id, $crustId, SelectionRules::exactlyOne(), SortOrder::first()));

        $add = app(AddStandardItem::class);
        $add->handle(new AddStandardItemInput($this->pizza->id, $this->pizza->variants()->firstOrFail()->id, [$crustId => [$stuffedId]], 'less spicy', 2));
        $add->handle(new AddStandardItemInput($this->fries->id, $this->fries->variants()->firstOrFail()->id));
        $this->number = app(PlaceOrder::class)->handle(new PlaceOrderInput(
            'checkout-key-00001', $this->user->id, new CheckoutChoices(OrderType::Pickup, $locationId, null, 'asap'),
            'Rahim', '01712345678', '', '', '', PaymentMethod::CashOnDelivery, Money::fromTaka(1300),
        ))->number;
        $this->cart = fn (): array => array_map(
            fn ($line): array => [$line->productName, $line->quantity, $line->unitPrice?->poisha(), $line->options[0]->name ?? null, $line->note],
            app(GetPricedCart::class)->handle()->lines,
        );
        $this->reorder = fn () => $this->from("/account/orders/{$this->number}")->post("/account/orders/{$this->number}/reorder");
    });

    it('fills the cart with the same choices, at the prices of today', function (): void {
        $this->pizza->variants()->firstOrFail()->update(['price' => 50_000]);
        expect(($this->cart)())->toBe([]);

        ($this->reorder)()->assertRedirect('/cart')->assertSessionHas('success')->assertSessionMissing('status');

        expect(($this->cart)())->toBe([['Margherita', 2, 65_000, 'Stuffed', 'less spicy'], ['Fries', 1, 10_000, null, null]]);
        $this->assertDatabaseCount('orders', 1);
    });

    it('leaves out what is sold out and says so', function (): void {
        $this->fries->update(['is_available' => false]);

        ($this->reorder)()->assertRedirect('/cart');

        expect(array_column(($this->cart)(), 0))->toBe(['Margherita']);
        $this->get('/cart')->assertOk()->assertSee('Not added: Fries:');
    });

    it('stays on the page when nothing can be added', function (): void {
        ProductModel::query()->update(['is_available' => false]);

        ($this->reorder)()->assertRedirect("/account/orders/{$this->number}")->assertSessionHas('error');
        expect(($this->cart)())->toBe([]);
    });

    it('reports the items of an order from before the ids were saved', function (): void {
        OrderLineModel::query()->update(['variant_id' => null, 'option_ids' => null]);

        ($this->reorder)()->assertSessionHas('error', 'Nothing was added to your cart. Margherita: Please choose it on the menu. Fries: Please choose it on the menu.');
    });
});
