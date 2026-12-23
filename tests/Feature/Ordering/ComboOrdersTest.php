<?php

declare(strict_types=1);

use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Cart\Presentation\Livewire\CartPage;
use App\Modules\Cart\Presentation\Livewire\MiniCart;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\PlaceOrderInput;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Application\UseCases\Checkout\PlaceOrder;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Ordering\Presentation\Livewire\CheckoutPage;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\PdfGenerator;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Support\FamilyCombo;

/*
| A combo from the cart to the kitchen, on the real pages. Wednesday 12:00, pickup at Gulshan.
| In the cart: 2 Family Combos with Margherita, Pepperoni (+৳100) and Truffle wings (+৳30) = ৳2,630 each.
*/
beforeEach(function (): void {
    Cache::flush();
    $this->app->instance(Clock::class, FrozenClock::at('2026-12-23 12:00'));
    $this->actingAs($this->user = User::factory()->create());
    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $this->branchId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
    ));
    $this->menu = new FamilyCombo;
    $this->menu->addToCart(['Pepperoni', 'Margherita'], 'Truffle', 'no onions', 2);

    $this->place = function (): Order {
        $placed = app(PlaceOrder::class)->handle(new PlaceOrderInput(
            'checkout-key-00001', $this->user->id, new CheckoutChoices(OrderType::Pickup, $this->branchId, null, 'asap'),
            'Rahim', '01712345678', '', '', '', PaymentMethod::CashOnDelivery, Money::fromTaka(5260),
        ));

        return app(OrderRepository::class)->findByNumber(OrderNumber::fromString($placed->number));
    };
});

it('shows what is in the combo in the cart, the mini cart and at the checkout', function (): void {
    Livewire::test(CartPage::class)->assertSeeInOrder(['Family Combo', '৳5,260', '৳2,630', 'each', 'Margherita', 'Large', 'Pepperoni', '+৳100', 'Wings', '6 pcs', 'Flavour: Truffle', '+৳30']);
    Livewire::test(MiniCart::class)->dispatch('cart-item-added')->assertSeeHtmlInOrder(['Family Combo', '2 × combo: Margherita, Pepperoni, Wings', '৳5,260']);
    Livewire::test(CheckoutPage::class)->assertSeeInOrder(['2 × Family Combo', '৳5,260', '1 × Margherita, Large', '1 × Pepperoni, Large', '1 × Wings, 6 pcs (Flavour: Truffle)']);
});

it('says why a combo cannot be ordered any more', function (): void {
    $this->menu->combo->update(['available_until' => '2026-12-22 23:59:00']);

    foreach ([CartPage::class, CheckoutPage::class] as $page) {
        Livewire::test($page)->assertSee('Family Combo')->assertSee('is a limited offer and cannot be ordered now.');
    }
});

it('takes as long as its slowest item, and every item knows its station', function (): void {
    $line = app(CartReader::class)->read()->lines[0];

    expect($line->leadMinutes)->toBe(40)
        ->and(array_map(fn (OrderComboItem $item): string => $item->kitchenStation, $line->comboItems))->toBe(['Oven', 'Oven', 'Fryer']);
});

it('keeps the order as it was when the menu changes', function (): void {
    $order = ($this->place)();
    $this->menu->margherita->update(['name' => 'Margherita Speciale']);
    $this->menu->sides->delete();
    $this->menu->pizzas->choices()->update(['upcharge' => 99_900]);

    $line = app(OrderRepository::class)->find((int) $order->id())->lines()[0];

    expect($line->type())->toBe(OrderLineType::Combo)
        ->and($line->productId())->toBe($this->menu->combo->id)
        ->and($line->unitPrice()->poisha())->toBe(263_000)
        ->and($line->note())->toBe('no onions')
        ->and(array_map(fn (OrderComboItem $item): string => $item->description(), $line->comboItems()))
        ->toBe(['1 × Margherita, Large', '1 × Pepperoni, Large', '1 × Wings, 6 pcs (Flavour: Truffle)'])
        ->and($line->comboItems()[1]->upcharge->poisha())->toBe(10_000)
        ->and($line->comboItems()[2]->options[0]->price->poisha())->toBe(3_000);
});

it('shows the combo to the staff: on the order, on the kitchen ticket and on the invoice', function (): void {
    $url = '/admin/orders/'.($this->place)()->id();
    $this->actingAs(User::factory()->staff()->create());

    $this->get($url)->assertOk()
        ->assertSeeInOrder(['2 × Family Combo', '৳5,260', '৳2,630', 'Pizzas:', '1 × Margherita, Large', '1 × Pepperoni, Large', '+৳100', 'Wings:', '1 × Wings, 6 pcs', 'Flavour: Truffle', '+৳30', 'The order has 2 of them', 'Note: no onions'])
        ->assertDontSee('Family Combo, ');
    $this->get("{$url}/kitchen-ticket")->assertOk()
        ->assertSeeInOrder(['Oven', '2 × Margherita', 'Large', 'Part of: Family Combo', 'no onions', '2 × Pepperoni', 'Fryer', '2 × Wings', '6 pcs', 'Flavour: Truffle', 'no onions'])
        ->assertDontSee('Packing')->assertDontSee('2 × Family Combo');

    $this->app->instance(PdfGenerator::class, new class implements PdfGenerator
    {
        public function fromHtml(string $html): string
        {
            return $html;
        }
    });
    $this->get("{$url}/invoice")->assertOk()->assertSeeInOrder(['Family Combo', '1 × Margherita, Large', '1 × Wings, 6 pcs (Flavour: Truffle)', '৳2,630', '৳5,260']);
});

it('shows the combo to the customer', function (): void {
    $number = ($this->place)()->number()->value();

    $this->get("/account/orders/{$number}")->assertOk()
        ->assertSeeInOrder(['2 × Family Combo', '৳5,260', '1 × Margherita, Large', '1 × Pepperoni, Large', '1 × Wings, 6 pcs (Flavour: Truffle)', 'Note: no onions']);
});

it('can be ordered again with the same picks at the price of today', function (): void {
    $number = ($this->place)()->number()->value();
    $this->menu->combo->variants()->firstOrFail()->update(['price' => 260_000]);

    $this->post("/account/orders/{$number}/reorder")->assertRedirect('/cart')->assertSessionHas('success');
    $line = app(GetPricedCart::class)->handle()->lines[0];

    expect($line->quantity)->toBe(2)
        ->and($line->note)->toBe('no onions')
        ->and($line->unitPrice->poisha())->toBe(273_000)
        ->and(array_column($line->comboItems, 'productName'))->toBe(['Margherita', 'Pepperoni', 'Wings']);
});

it('is not added again when a slot was removed meanwhile', function (): void {
    $number = ($this->place)()->number()->value();
    $this->menu->sides->delete();

    $this->from("/account/orders/{$number}")->post("/account/orders/{$number}/reorder")->assertSessionHas('error');
    expect(app(GetPricedCart::class)->handle()->lines)->toBe([]);
});
