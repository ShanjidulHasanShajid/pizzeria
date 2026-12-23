<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\PricedCart;
use App\Modules\Cart\Application\DTOs\PricedComboItem;
use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Cart\Domain\Enums\CartLineStatus;
use App\Modules\Cart\Domain\Exceptions\CartRejected;
use App\Modules\Cart\Infrastructure\Persistence\Models\CartLine;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Illuminate\Support\Facades\DB;
use Tests\Support\FamilyCombo;

/*
| The whole way with the real menu, the real pricing engine and the real database. See FamilyCombo.
*/
beforeEach(function (): void {
    $this->app->instance(Clock::class, FrozenClock::at('2026-12-23 12:00'));
    $this->menu = new FamilyCombo;
    $this->cart = fn (): PricedCart => app(GetPricedCart::class)->handle();
});

it('adds a combo and reads the same picks back', function (): void {
    $this->menu->addToCart(['Pepperoni', 'Margherita'], 'Truffle', 'no onions', 2);
    $line = ($this->cart)()->lines[0];

    expect(array_map(fn (PricedComboItem $item): array => [$item->slotName, $item->quantity, $item->productName, $item->variantLabel, $item->upcharge->poisha()], $line->comboItems))
        ->toBe([['Pizzas', 1, 'Margherita', 'Large', 0], ['Pizzas', 1, 'Pepperoni', 'Large', 10_000], ['Wings', 1, 'Wings', '6 pcs', 0]])
        ->and($line->comboItems[2]->options[0]->name)->toBe('Truffle')
        ->and($line->comboItems[2]->options[0]->charged->poisha())->toBe(3_000)
        ->and($line->productName)->toBe('Family Combo')
        ->and($line->unitPrice->poisha())->toBe(263_000)
        ->and($line->lineTotal->poisha())->toBe(526_000)
        ->and($line->status)->toBe(CartLineStatus::Ok);
});

it('merges the same combo, whatever the order of the clicks', function (): void {
    $this->menu->addToCart(['Pepperoni', 'Margherita']);
    $this->menu->addToCart(['Margherita', 'Pepperoni']);
    $this->menu->addToCart(['Margherita', 'Margherita']);

    expect(array_column(($this->cart)()->lines, 'quantity'))->toBe([2, 1])
        ->and(CartLine::query()->count())->toBe(2);
});

it('refuses a combo that is not filled, over, sold out or no combo at all', function (Closure $happens, string $message): void {
    $happens($this->menu);

    expect(fn () => $this->menu->addToCart())->toThrow(CartRejected::class, $message);
    expect(CartLine::query()->count())->toBe(0);
})->with([
    'a slot needs more picks' => [fn (FamilyCombo $menu) => $menu->pizzas->update(['quantity' => 3]), 'Pizzas: choose exactly 3.'],
    'over since yesterday' => [fn (FamilyCombo $menu) => $menu->combo->update(['available_until' => '2026-12-22 23:59:00']), 'limited offer'],
    'an item is sold out' => [fn (FamilyCombo $menu) => $menu->wings->update(['is_available' => false]), 'sold out'],
    'not published' => [fn (FamilyCombo $menu) => $menu->combo->update(['is_published' => false]), 'not on the menu'],
    'a normal product' => [fn (FamilyCombo $menu) => $menu->combo->update(['type' => 'standard']), 'no longer on the menu'],
]);

it('shows a new price, and blocks the checkout when an item is gone', function (): void {
    $this->menu->addToCart(['Pepperoni', 'Pepperoni']);
    $this->menu->pizzas->choices()->update(['upcharge' => 15_000]);
    $line = ($this->cart)()->lines[0];

    expect($line->status)->toBe(CartLineStatus::PriceChanged)
        ->and($line->lastUnitPrice->poisha())->toBe(270_000)
        ->and($line->unitPrice->poisha())->toBe(280_000);

    $this->menu->pepperoni->delete();
    $cart = ($this->cart)();

    expect($cart->lines[0]->status)->toBe(CartLineStatus::Unavailable)
        ->and($cart->lines[0]->productName)->toBe('Family Combo')
        ->and($cart->lines[0]->problem)->toContain('no longer on the menu')
        ->and($cart->canCheckOut())->toBeFalse();
});

it('needs as many queries for three combos as for one', function (): void {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        ($this->cart)();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $this->menu->addToCart();
    $one = $countQueries();
    $this->menu->addToCart(['Pepperoni', 'Pepperoni']);
    $this->menu->addToCart(['Pepperoni', 'Margherita'], 'Truffle');

    expect($countQueries())->toBe($one);
});
