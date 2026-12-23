<?php

declare(strict_types=1);

use App\Modules\Catalog\Application\DTOs\AddComboChoiceInput;
use App\Modules\Catalog\Application\DTOs\AddComboSlotInput;
use App\Modules\Catalog\Application\DTOs\BulkAddComboChoicesInput;
use App\Modules\Catalog\Application\DTOs\BulkAddComboChoicesResult;
use App\Modules\Catalog\Application\DTOs\ChangeComboUpchargeInput;
use App\Modules\Catalog\Application\DTOs\ComboChoiceInput;
use App\Modules\Catalog\Application\DTOs\ComboSlotInput;
use App\Modules\Catalog\Application\DTOs\ReorderComboSlotsInput;
use App\Modules\Catalog\Application\DTOs\UpdateComboSlotInput;
use App\Modules\Catalog\Application\Services\ComboEditor;
use App\Modules\Catalog\Application\UseCases\Combos\AddComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\AddComboSlot;
use App\Modules\Catalog\Application\UseCases\Combos\BulkAddComboChoices;
use App\Modules\Catalog\Application\UseCases\Combos\ChangeComboUpcharge;
use App\Modules\Catalog\Application\UseCases\Combos\RemoveComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\RemoveComboSlot;
use App\Modules\Catalog\Application\UseCases\Combos\ReorderComboSlots;
use App\Modules\Catalog\Application\UseCases\Combos\SetDefaultComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\UpdateComboSlot;
use App\Modules\Catalog\Domain\Entities\Category;
use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Entities\Variant;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Exceptions\InvalidCombo;
use App\Modules\Catalog\Domain\ValueObjects\LeadTime;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;
use Tests\Unit\Catalog\Fakes\InMemoryCategoryRepository;
use Tests\Unit\Catalog\Fakes\InMemoryProductRepository;
use Tests\Unit\Identity\PassThroughTransactionManager;

/*
| Category 1 "Pizza": Margherita (Personal, Large), Pepperoni (Personal, Large), Calzone (Regular only).
| Category 2 "Deals": the combo, still without slots.
*/
beforeEach(function (): void {
    $this->products = new InMemoryProductRepository;
    $this->categories = new InMemoryCategoryRepository;
    $this->categories->save(Category::create('Pizza', Slug::fromString('pizza'), 1, SortOrder::first()));
    $this->categories->save(Category::create('Deals', Slug::fromString('deals'), 1, SortOrder::fromInt(20)));

    $this->product = function (string $name, array $sizes, ProductType $type = ProductType::Standard, int $categoryId = 1): int {
        $variants = array_map(fn (string $size): Variant => Variant::create($size, Money::fromTaka(500), SortOrder::first()), $sizes);
        $product = Product::create($type, $categoryId, $name, Slug::fromString(mb_strtolower($name)), LeadTime::fromStock(), clone $variants[0], SortOrder::first());
        $variants[0]->markAsDefault();
        $product->replaceVariants($variants);

        return $this->products->save($product);
    };
    $this->variantId = fn (int $productId, string $size): int => (int) $this->products->find($productId)->variant($size)->id();

    $this->margherita = ($this->product)('Margherita', ['Personal', 'Large']);
    $this->pepperoni = ($this->product)('Pepperoni', ['Personal', 'Large']);
    ($this->product)('Calzone', ['Regular']);
    $this->combo = ($this->product)('Family', ['Combo'], ProductType::Combo, 2);

    $this->editor = new ComboEditor($this->products, new PassThroughTransactionManager);
    $this->addSlot = function (string $name, int $quantity = 1): int {
        (new AddComboSlot($this->editor))->handle(new AddComboSlotInput($this->combo, $name, $quantity));
        $slots = $this->products->find($this->combo)->slots();

        return (int) end($slots)->id();
    };
    $this->addChoice = fn (int $slotId, int $productId, string $size, int $upcharge = 0) => (new AddComboChoice($this->editor, $this->products))
        ->handle(new AddComboChoiceInput($this->combo, $slotId, $productId, ($this->variantId)($productId, $size), Money::fromTaka($upcharge)));
    $this->bulkAdd = fn (int $slotId, string $size, int $categoryId = 1, int $upcharge = 0): BulkAddComboChoicesResult => (new BulkAddComboChoices($this->editor, $this->products, $this->categories))
        ->handle(new BulkAddComboChoicesInput($this->combo, $slotId, $categoryId, $size, Money::fromTaka($upcharge)));
    $this->publish = function (): void {
        $combo = $this->products->find($this->combo);
        $combo->publish();
        $this->products->save($combo);
    };

    /** @return list<string> "Pizzas x2: Margherita*, Pepperoni +100" */
    $this->describe = fn (): array => array_map(fn (ComboSlot $slot): string => "{$slot->name()} x{$slot->quantity()->value()}: ".implode(', ', array_map(
        fn (ComboChoice $choice): string => $this->products->find($choice->productId())->name()
            .($choice->isDefault() ? '*' : '').($choice->upcharge()->isZero() ? '' : ' +'.intdiv($choice->upcharge()->poisha(), 100)),
        $slot->choices(),
    )), $this->products->find($this->combo)->slots());
});

describe('slots', function (): void {
    it('adds, changes, reorders and removes slots', function (): void {
        $pizzas = ($this->addSlot)('Pizzas', 2);
        $drink = ($this->addSlot)('Drink');
        expect(($this->describe)())->toBe(['Pizzas x2: ', 'Drink x1: ']);

        (new UpdateComboSlot($this->editor))->handle(new UpdateComboSlotInput($this->combo, $pizzas, 'Large pizzas', 3));
        (new ReorderComboSlots($this->editor))->handle(new ReorderComboSlotsInput($this->combo, [$drink, $pizzas]));
        expect(($this->describe)())->toBe(['Drink x1: ', 'Large pizzas x3: ']);

        (new RemoveComboSlot($this->editor))->handle(new ComboSlotInput($this->combo, $drink));
        expect(($this->describe)())->toBe(['Large pizzas x3: ']);
    });

    it('does not add an empty slot to a combo that is on the site', function (): void {
        ($this->addChoice)(($this->addSlot)('Pizzas'), $this->margherita, 'Large');
        ($this->publish)();

        expect(fn () => ($this->addSlot)('Drink'))->toThrow(InvalidCombo::class)
            ->and(($this->describe)())->toBe(['Pizzas x1: Margherita*']);
    });

    it('works on combos only', function (int $id): void {
        expect(fn () => (new AddComboSlot($this->editor))->handle(new AddComboSlotInput($id, 'Drink', 1)))->toThrow(EntityNotFound::class);
    })->with(['a normal product' => 1, 'an unknown id' => 999]);
});

describe('choices', function (): void {
    it('adds choices, and changes the upcharge and the default', function (): void {
        $slot = ($this->addSlot)('Pizzas', 2);
        ($this->addChoice)($slot, $this->margherita, 'Large');
        ($this->addChoice)($slot, $this->pepperoni, 'Large', 100);
        expect(($this->describe)())->toBe(['Pizzas x2: Margherita*, Pepperoni +100']);

        $pepperoni = (int) $this->products->find($this->combo)->slot($slot)->choices()[1]->id();
        (new ChangeComboUpcharge($this->editor))->handle(new ChangeComboUpchargeInput($this->combo, $slot, $pepperoni, Money::fromTaka(150)));
        (new SetDefaultComboChoice($this->editor))->handle(new ComboChoiceInput($this->combo, $slot, $pepperoni));
        expect(($this->describe)())->toBe(['Pizzas x2: Margherita, Pepperoni* +150']);

        (new RemoveComboChoice($this->editor))->handle(new ComboChoiceInput($this->combo, $slot, $pepperoni));
        expect(($this->describe)())->toBe(['Pizzas x2: Margherita*']);
    });

    it('refuses an unknown item, another combo, and the same item in the same size twice', function (): void {
        $slot = ($this->addSlot)('Pizzas');
        $other = ($this->product)('Party', ['Combo'], ProductType::Combo, 2);
        ($this->addChoice)($slot, $this->margherita, 'Large');

        expect(fn () => (new AddComboChoice($this->editor, $this->products))->handle(new AddComboChoiceInput($this->combo, $slot, 999, 1, Money::zero())))->toThrow(ValidationFailed::class)
            ->and(fn () => ($this->addChoice)($slot, $other, 'Combo'))->toThrow(InvalidCombo::class)
            ->and(fn () => ($this->addChoice)($slot, $this->margherita, 'Large'))->toThrow(InvalidCombo::class)
            ->and(($this->describe)())->toBe(['Pizzas x1: Margherita*']);
    });
});

describe('bulk add', function (): void {
    it('adds every item of the category that has the size, and skips what is there already', function (): void {
        $slot = ($this->addSlot)('Pizzas', 2);
        ($this->addChoice)($slot, $this->pepperoni, 'Large', 100);

        $result = ($this->bulkAdd)($slot, 'large', upcharge: 50);

        expect([$result->added, $result->alreadyOffered])->toBe([1, 1])
            ->and(($this->describe)())->toBe(['Pizzas x2: Pepperoni* +100, Margherita +50']);
    });

    it('explains a size or category that gives nothing', function (int $categoryId, string $size, string $field): void {
        $slot = ($this->addSlot)('Pizzas');

        try {
            ($this->bulkAdd)($slot, $size, $categoryId);
            $this->fail('It should be refused.');
        } catch (ValidationFailed $failure) {
            expect(array_keys($failure->errors()))->toBe([$field]);
        }
    })->with([
        'no such size' => [1, '1.5 L', 'size'],
        'only combos in the category' => [2, 'Combo', 'size'],
        'no such category' => [99, 'Large', 'category_id'],
    ]);
});
