<?php

declare(strict_types=1);

use App\Modules\Catalog\Infrastructure\Persistence\Models\Category as CategoryModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\KitchenStation as KitchenStationModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Catalog\Infrastructure\Persistence\Models\ProductVariant as ProductVariantModel;
use App\Modules\Catalog\Presentation\Livewire\Admin\ComboSlots;
use App\Modules\Content\Domain\Enums\Weekday;
use App\Modules\Content\Domain\Repositories\LocationRepository;
use App\Modules\Content\Domain\ValueObjects\Location;
use App\Modules\Content\Domain\ValueObjects\LocationDetails;
use App\Modules\Content\Domain\ValueObjects\OpeningHours;
use App\Modules\Customization\Presentation\Livewire\ComboConfigurator;
use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Infrastructure\Persistence\Models\Order as OrderModel;
use App\Modules\Ordering\Presentation\Livewire\CheckoutPage;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
| From the empty admin form to the kitchen: an admin builds a combo on the real screens, a customer buys it.
| Margherita ৳1,000 and Pepperoni ৳1,300 (Oven), Wings ৳420 (Fryer), Cola ৳150 (Drinks). Wednesday 12:00, pickup.
*/
beforeEach(function (): void {
    Cache::flush();
    $this->app->instance(Clock::class, FrozenClock::at('2026-12-23 12:00'));
    $everyDay = array_fill_keys(array_map(fn (Weekday $day): string => $day->value, Weekday::cases()), ['11:00', '23:00']);
    $this->branchId = app(LocationRepository::class)->save(Location::create(
        LocationDetails::fromInput('Gulshan', 'Road 11', '', '16247', '', '', '', true), OpeningHours::fromWeek($everyDay), true, SortOrder::first(),
    ));
    $category = fn (string $station): CategoryModel => CategoryModel::factory()->for(KitchenStationModel::factory()->create(['name' => $station]))->create();
    $this->deals = $category('Packing');
    $oven = $category('Oven');
    $item = fn (CategoryModel $category, string $name, int $taka): ProductModel => ProductModel::factory()->for($category)
        ->has(ProductVariantModel::factory()->asDefault()->state(['label' => 'Large', 'price' => $taka * 100]), 'variants')
        ->create(['name' => $name, 'lead_time_minutes' => 25]);
    $this->items = [
        'Margherita' => $item($oven, 'Margherita', 1000),
        'Pepperoni' => $item($oven, 'Pepperoni', 1300),
        'Wings' => $item($category('Fryer'), 'Wings', 420),
        'Cola' => $item($category('Drinks'), 'Cola', 150),
    ];
    $this->admin = User::factory()->admin()->create();

    /** @param list<array{0: string, 1: int, 2: list<string>}> $slots name, picks, items; the first item is the default */
    $this->build = function (string $name, string $price, bool $isGift, array $slots): ProductModel {
        $this->actingAs($this->admin)->post('/admin/products', [
            'type' => 'combo', 'category_id' => $this->deals->id, 'name' => $name, 'lead_time_minutes' => '0', 'is_available' => '1',
            'variants' => [['id' => '', 'label' => 'Combo', 'price' => $price]], 'default_variant' => '0', 'is_giftable' => $isGift ? '1' : '0',
        ])->assertSessionHasNoErrors();
        $combo = ProductModel::query()->where('name', $name)->firstOrFail();
        $screen = Livewire::test(ComboSlots::class, ['comboId' => $combo->id]);

        foreach ($slots as [$slotName, $picks, $items]) {
            $screen->set('newSlot.name', $slotName)->set('newSlot.quantity', (string) $picks)->call('addSlot')->assertHasNoErrors();
            $slotId = $combo->comboSlots()->where('name', $slotName)->firstOrFail()->id;

            foreach ($items as $itemName) {
                $screen->set("newChoice.{$slotId}.variantId", (string) $this->items[$itemName]->variants()->firstOrFail()->id)
                    ->call('addChoice', $slotId)->assertHasNoErrors();
            }
        }

        $this->patch("/admin/products/{$combo->id}/published")->assertSessionHas('success');

        return $combo->refresh();
    };
    $this->checkout = function (ProductModel $combo): Testable {
        Livewire::test(ComboConfigurator::class, ['comboId' => $combo->id])->call('addToCart')->assertDispatched('cart-item-added');

        return Livewire::test(CheckoutPage::class)->set('type', 'pickup')->set('locationId', (string) $this->branchId);
    };
});

it('sells a combo that an admin has just built', function (string $name, string $price, array $slots, string $savings, int $total, array $ticket): void {
    $combo = ($this->build)($name, $price, false, $slots);
    $this->actingAs(User::factory()->create());
    $this->get('/meal-deals')->assertSeeInOrder([$name, "You save {$savings}"]);

    ($this->checkout)($combo)
        ->assertDontSee('Name of the recipient')
        ->call('place')->assertHasNoErrors()->assertRedirect(route('orders.success'));
    $order = OrderModel::query()->sole();

    expect($order->total)->toBe($total);
    $this->actingAs($this->admin)->get("/admin/orders/{$order->id}/kitchen-ticket")->assertOk()
        ->assertSeeInOrder($ticket)->assertDontSee('Packing')->assertDontSee('GIFT');
})->with([
    // 2 x 1000 + 420 + 150 - 1999
    'Family Combo' => ['Family Combo', '1999', [['Pizzas', 2, ['Margherita', 'Pepperoni']], ['Wings', 1, ['Wings']], ['Drink', 1, ['Cola']]], '৳571', 199_900, ['Oven', '2 × Margherita', 'Fryer', '1 × Wings', 'Drinks', '1 × Cola']],
    // 1000 + 150 - 999
    'Personal Combo' => ['Personal Combo', '999', [['Pizza', 1, ['Margherita', 'Pepperoni']], ['Drink', 1, ['Cola']]], '৳151', 99_900, ['Oven', '1 × Margherita', 'Drinks', '1 × Cola']],
    // 4 x 1000 + 3 x 420 + 4 x 150 - 4500
    'Party Bundle' => ['Party Bundle', '4500', [['Pizzas', 4, ['Margherita', 'Pepperoni']], ['Wings', 3, ['Wings']], ['Drinks', 4, ['Cola']]], '৳1,360', 450_000, ['Oven', '4 × Margherita', 'Fryer', '3 × Wings', 'Drinks', '4 × Cola']],
]);

it('asks for whom a gift box is, and tells the staff and the customer', function (): void {
    $combo = ($this->build)('Birthday Box', '999', true, [['Pizza', 1, ['Margherita']], ['Drink', 1, ['Cola']]]);
    $this->actingAs($customer = User::factory()->create());
    $this->get('/gift-boxes')->assertSee('Birthday Box');

    ($this->checkout)($combo)
        ->assertSee('Name of the recipient')->assertSee('Message on the card (optional)')
        ->call('place')->assertHasErrors(['recipientName', 'recipientPhone'])->assertNoRedirect()
        ->set('recipientName', 'Karim')->set('recipientPhone', '12345')->set('giftMessage', str_repeat('x', 301))
        ->call('place')->assertHasErrors(['recipientPhone', 'giftMessage'])->assertHasNoErrors('recipientName')
        ->set('recipientPhone', '+880 1812-345678')->set('giftMessage', "Happy birthday!\n<b>Your team</b>")
        ->call('place')->assertHasNoErrors()->assertRedirect(route('orders.success'));

    $order = OrderModel::query()->sole();
    $card = ['Karim', 'Happy birthday!', '<b>Your team</b>'];
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'recipient_name' => 'Karim', 'recipient_phone' => '01812345678']);
    $this->get("/account/orders/{$order->order_number}")->assertOk()->assertSeeInOrder(['Gift for', ...$card])->assertDontSee('01812345678');
    $this->actingAs($this->admin)->get("/admin/orders/{$order->id}")->assertOk()->assertSeeInOrder(['Gift', 'Karim', '01812345678', 'Happy birthday!']);
    $this->get("/admin/orders/{$order->id}/kitchen-ticket")->assertOk()->assertSeeInOrder(['GIFT for', ...$card, 'Oven'])->assertDontSee('01812345678');
});
