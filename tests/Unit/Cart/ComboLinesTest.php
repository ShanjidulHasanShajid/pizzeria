<?php

declare(strict_types=1);

use App\Modules\Cart\Application\DTOs\AddComboToCartInput;
use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\DTOs\CartProduct;
use App\Modules\Cart\Application\DTOs\ComboPickInput;
use App\Modules\Cart\Application\DTOs\MergeGuestCartInput;
use App\Modules\Cart\Application\DTOs\PricedCartLine;
use App\Modules\Cart\Application\Services\CartEditor;
use App\Modules\Cart\Application\Services\CartPricer;
use App\Modules\Cart\Application\UseCases\AddComboToCart;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Cart\Application\UseCases\MergeGuestCart;
use App\Modules\Cart\Domain\Enums\CartLineStatus;
use App\Modules\Cart\Domain\Enums\CartLineType;
use App\Modules\Cart\Domain\Exceptions\CartRejected;
use App\Modules\Cart\Domain\ValueObjects\CartOwner;
use App\Modules\Cart\Domain\ValueObjects\ChosenOptions;
use App\Modules\Cart\Domain\ValueObjects\ComboPick;
use App\Modules\Cart\Domain\ValueObjects\ComboPicks;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use Tests\Unit\Cart\Fakes\FakeCartContext;
use Tests\Unit\Cart\Fakes\FakeLinePricing;
use Tests\Unit\Cart\Fakes\InMemoryCartProducts;
use Tests\Unit\Cart\Fakes\InMemoryCartRepository;
use Tests\Unit\Identity\PassThroughTransactionManager;

/*
| Combo 11 "Meal deal" costs ৳999 (its variant is 110), product 10 "Margherita" ৳450 (variant 101).
*/
beforeEach(function (): void {
    $this->carts = new InMemoryCartRepository;
    $this->context = new FakeCartContext;
    $this->pricing = new FakeLinePricing;
    $this->pricing->taka = [101 => 450];
    $this->pricing->comboTaka = [11 => 999];
    $products = new InMemoryCartProducts(new CartProduct(10, 'Margherita', true, 'margherita', null), new CartProduct(11, 'Meal deal', false, 'meal-deal', null));
    $transactions = new PassThroughTransactionManager;
    $editor = new CartEditor($this->context, $this->carts, $transactions);

    $add = new AddComboToCart($this->pricing, $editor);
    $this->add = fn (array $picks, int $quantity = 1, ?string $note = null, int $comboId = 11) => $add->handle(new AddComboToCartInput($comboId, $picks, $note, $quantity));
    $this->addPizza = fn () => (new AddStandardItem($products, $this->pricing, $editor))->handle(new AddStandardItemInput(10, 101));
    $this->merge = new MergeGuestCart($this->context, $this->carts, $transactions);
    /** @return list<PricedCartLine> */
    $this->lines = fn (): array => (new GetPricedCart($this->context, $this->carts, new CartPricer($this->pricing, $products)))->handle()->lines;
    $this->pizza = new ComboPickInput(1, 5, [3 => [9, 7]]);
    $this->drink = new ComboPickInput(2, 6);
});

it('puts a combo into the cart with the price of the server and the picks', function (): void {
    ($this->add)([$this->pizza, $this->drink], 2, 'no onions');
    $line = ($this->lines)()[0];
    $saved = $this->carts->find($this->context->current())->lines()[0];

    expect($line->productName)->toBe('Meal deal')
        ->and($line->variantId)->toBe(110)
        ->and($line->variantLabel)->toBeNull()
        ->and($line->comboItems)->toHaveCount(2)
        ->and($line->comboItems[0]->optionIds)->toBe([3 => [7, 9]])
        ->and($line->lineTotal->poisha())->toBe(199_800)
        ->and($line->note)->toBe('no onions')
        ->and($line->status)->toBe(CartLineStatus::Ok)
        ->and($saved->type())->toBe(CartLineType::Combo)
        ->and($saved->options()->toArray())->toBe([]);
});

it('has no place for a price', function (): void {
    $fields = fn (string $class): array => array_map(fn (ReflectionProperty $field): string => $field->getName(), (new ReflectionClass($class))->getProperties());

    expect($fields(AddComboToCartInput::class))->toBe(['comboId', 'picks', 'note', 'quantity'])
        ->and($fields(ComboPickInput::class))->toBe(['slotId', 'choiceId', 'options']);
});

it('merges the same picks in any order, and nothing else', function (): void {
    ($this->add)([$this->pizza, $this->drink]);
    ($this->add)([$this->drink, new ComboPickInput(1, 5, [3 => [7, 9]])]);
    expect(array_column(($this->lines)(), 'quantity'))->toBe([2]);

    ($this->add)([$this->pizza, new ComboPickInput(2, 7)]);            // another drink
    ($this->add)([new ComboPickInput(1, 5, [3 => [7]]), $this->drink]); // other options
    ($this->add)([$this->pizza, $this->drink], note: 'no onions');
    ($this->add)([$this->pizza, $this->pizza, $this->drink]);           // one more of the same
    expect(array_column(($this->lines)(), 'quantity'))->toBe([2, 1, 1, 1, 1]);
});

it('refuses what the pricing refuses, and adds nothing', function (): void {
    expect(fn () => ($this->add)([$this->pizza], comboId: 10))->toThrow(CartRejected::class, 'This offer is over.')
        ->and(($this->lines)())->toBe([]);
});

it('refuses impossible ids', function (int $slotId, int $choiceId): void {
    expect(fn () => ($this->add)([new ComboPickInput($slotId, $choiceId)]))->toThrow(InvalidValue::class);
})->with([[0, 5], [1, 0], [-1, 5]]);

it('prices combos and normal products side by side, in the order of the cart', function (): void {
    ($this->addPizza)();
    ($this->add)([$this->pizza]);
    $this->pricing->comboTaka = [11 => 1099];
    [$pizza, $combo] = ($this->lines)();

    expect([$pizza->productName, $combo->productName])->toBe(['Margherita', 'Meal deal'])
        ->and($pizza->status)->toBe(CartLineStatus::Ok)
        ->and($combo->status)->toBe(CartLineStatus::PriceChanged)
        ->and($combo->unitPrice->poisha())->toBe(109_900);

    $this->pricing->comboTaka = [];
    expect(($this->lines)()[1]->status)->toBe(CartLineStatus::Unavailable)
        ->and(($this->lines)()[1]->problem)->toBe('This offer is over.')
        ->and(($this->lines)()[0]->status)->toBe(CartLineStatus::Ok);
});

it('keeps the picks when a guest logs in', function (): void {
    ($this->add)([$this->pizza, $this->drink]);
    $this->context->customer = CartOwner::customer(7);
    $this->merge->handle(new MergeGuestCartInput(7));

    expect($this->carts->find(CartOwner::customer(7))->lines()[0]->picks()->all())->toHaveCount(2);
});

it('compares picks by value and keeps equal ones', function (): void {
    $pick = fn (int $slot, int $choice): ComboPick => ComboPick::of($slot, $choice, ChosenOptions::none());

    expect(ComboPicks::of($pick(2, 1), $pick(1, 3), $pick(1, 3))->all())->toEqual([$pick(1, 3), $pick(1, 3), $pick(2, 1)])
        ->and(ComboPicks::of($pick(1, 3))->equals(ComboPicks::of($pick(1, 3), $pick(1, 3))))->toBeFalse()
        ->and(ComboPicks::none()->equals(ComboPicks::of()))->toBeTrue();
});
