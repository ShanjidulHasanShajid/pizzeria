<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\PricedCart;
use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Customization\Presentation\Livewire\ComboConfigurator;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\FamilyCombo;

/*
| Family Combo ৳2,500. "Pizzas": 2 of Margherita (default) or Pepperoni (+৳100). "Wings": always the same,
| with a required flavour: BBQ (৳0) or Truffle (+৳30). See FamilyCombo.
*/
beforeEach(function (): void {
    $this->menu = new FamilyCombo;
    $this->pizza = fn (int $pick): string => "picks.{$this->menu->pizzas->id}.{$pick}";
    $this->flavour = "single.{$this->menu->sides->id}.0.{$this->menu->flavourGroupId()}";
    $this->pepperoni = (string) $this->menu->choiceId('Pepperoni');
    $this->component = fn (): Testable => Livewire::test(ComboConfigurator::class, ['comboId' => $this->menu->combo->id]);
    $this->ready = fn (): Testable => ($this->component)()->set($this->flavour, (string) $this->menu->flavourId('BBQ'));
    // The total of the last render in poisha, null when the choice was refused.
    $this->total = fn (Testable $component): ?int => $component->viewData('quote')?->combo?->lineTotal->poisha();
    $this->cart = fn (): PricedCart => app(GetPricedCart::class)->handle();
});

it('shows the slots, the choices with their upcharge and the required options', function (): void {
    ($this->component)()->assertOk()
        ->assertSeeInOrder(['Pizzas', 'Choose 2', 'Margherita, Large', 'Pepperoni, Large', '+৳100', 'Wings', '1 × Wings, 6 pcs', 'Flavour', 'Required, choose 1', 'BBQ', 'Free', 'Truffle', '+৳30'])
        ->assertSeeHtml('wire:model.live="'.($this->pizza)(1).'"')
        ->assertSeeHtml('wire:model.live="'.$this->flavour.'"')
        ->assertDontSeeHtml("wire:model.live=\"picks.{$this->menu->sides->id}.0\""); // one item: nothing to choose
});

it('starts with the defaults and says at the slot what is still missing', function (): void {
    $component = ($this->component)()
        ->assertSet(($this->pizza)(0), (string) $this->menu->choiceId('Margherita'))
        ->assertSet(($this->pizza)(1), (string) $this->menu->choiceId('Margherita'))
        ->assertSeeHtmlInOrder(['id="slot-problem-'.$this->menu->sides->id.'"', 'Please choose: Flavour.', 'From', '৳2,500']);

    expect(($this->total)($component))->toBeNull();
});

it('updates the total with every choice', function (): void {
    $component = ($this->ready)()->assertDontSee('Please choose: Flavour');
    expect(($this->total)($component))->toBe(250_000);

    $component->set(($this->pizza)(1), $this->pepperoni);
    expect(($this->total)($component))->toBe(260_000);

    $component->set(($this->pizza)(0), $this->pepperoni)->set($this->flavour, (string) $this->menu->flavourId('Truffle'));
    expect(($this->total)($component))->toBe(273_000);

    $component->call('more')->assertSee('৳2,730 each');
    expect(($this->total)($component))->toBe(546_000);
});

it('puts the combo into the cart with the picks and the note', function (): void {
    ($this->ready)()
        ->set(($this->pizza)(1), $this->pepperoni)
        ->set('note', 'no onions')
        ->call('more')
        ->call('addToCart')
        ->assertDispatched('cart-changed')->assertDispatched('cart-item-added')
        ->assertSet('quantity', 1)->assertSet('note', '')
        ->assertSet(($this->pizza)(1), $this->pepperoni);
    $line = ($this->cart)()->lines[0];

    expect($line->productName)->toBe('Family Combo')
        ->and($line->quantity)->toBe(2)
        ->and($line->note)->toBe('no onions')
        ->and($line->unitPrice->poisha())->toBe(260_000)
        ->and(array_map(fn ($item): string => "{$item->quantity} {$item->productName}", $line->comboItems))->toBe(['1 Margherita', '1 Pepperoni', '1 Wings']);
});

it('refuses a combo that is not complete', function (): void {
    ($this->component)()->call('addToCart')->assertNotDispatched('cart-item-added'); // no flavour
    ($this->ready)()->set(($this->pizza)(0), '')->assertSee('Pizzas: choose exactly 2.')->call('addToCart')->assertNotDispatched('cart-item-added');

    expect(($this->cart)()->lines)->toBe([]);
});

it('never trusts what the browser sends', function (Closure $tamper, string $message): void {
    $component = $tamper(($this->ready)(), $this)->assertSee($message)->call('addToCart')->assertNotDispatched('cart-item-added');

    expect(($this->total)($component))->toBeNull()
        ->and(($this->cart)()->lines)->toBe([]);
})->with([
    'the wings as a pizza' => [fn (Testable $component, object $test): Testable => $component->set(($test->pizza)(0), (string) $test->menu->choiceId('Wings')), 'not offered here'],
    'an unknown choice' => [fn (Testable $component, object $test): Testable => $component->set(($test->pizza)(0), '424242'), 'not offered here'],
    'text' => [fn (Testable $component, object $test): Testable => $component->set(($test->pizza)(0), '1 or 1=1'), 'choose exactly 2'],
    'a list instead of an id' => [fn (Testable $component, object $test): Testable => $component->set(($test->pizza)(0), ['1']), 'choose exactly 2'],
    'a slot that is no list' => [fn (Testable $component, object $test): Testable => $component->set("picks.{$test->menu->pizzas->id}", 'x'), 'choose exactly 2'],
    'an unknown flavour' => [fn (Testable $component, object $test): Testable => $component->set($test->flavour, '424242'), 'not offered here'],
]);

it('ignores more picks than the slot has', function (): void {
    $component = ($this->ready)()->set(($this->pizza)(2), $this->pepperoni);

    expect(($this->total)($component))->toBe(250_000);
});

it('does not let the browser change the combo or the quantity', function (string $property): void {
    ($this->component)()->set($property, 5);
})->with(['comboId', 'quantity'])->throws(CannotUpdateLockedPropertyException::class);

it('forgets the options of an item that is not picked any more', function (): void {
    $nuggets = $this->menu->sides->choices()->create([
        'product_id' => $this->menu->pepperoni->id, 'variant_id' => $this->menu->pepperoni->variants()->firstOrFail()->id, 'upcharge' => 0, 'is_default' => false, 'sort' => 20,
    ]);
    $wingsPick = "picks.{$this->menu->sides->id}.0";

    $component = ($this->ready)()->assertSeeHtml('type="radio" name="slot-'.$this->menu->sides->id.'"')
        ->set($wingsPick, (string) $nuggets->id)->assertDontSee('Flavour');
    expect(($this->total)($component))->toBe(250_000);

    $component->set($wingsPick, (string) $this->menu->choiceId('Wings'))->assertSet($this->flavour, '')->assertSee('Please choose: Flavour.');
});

it('starts with another item when the default is sold out', function (): void {
    $this->menu->margherita->update(['is_available' => false]);

    ($this->component)()->assertSet(($this->pizza)(0), $this->pepperoni)->assertSee('Margherita, Large (sold out)');
});

it('cannot be ordered while a slot has nothing to offer', function (): void {
    $this->menu->wings->update(['is_available' => false]);
    ($this->component)()->assertSeeInOrder(['1 × Wings, 6 pcs', '(sold out)', 'Wings: choose exactly 1.']);

    $this->menu->wings->delete();
    ($this->component)()->assertSee('Nothing to choose from right now.')->assertSee('Wings: choose exactly 1.');
});

it('says so when the combo has left the menu', function (): void {
    $component = ($this->ready)();
    $this->menu->combo->update(['is_published' => false]);

    $component->call('addToCart')->assertNotDispatched('cart-item-added')->assertSee('This combo is not on the menu any more.');
});
