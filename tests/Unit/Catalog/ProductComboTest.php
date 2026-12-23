<?php

declare(strict_types=1);

use App\Modules\Catalog\Domain\Entities\ComboChoice;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Entities\Variant;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Exceptions\InvalidCombo;
use App\Modules\Catalog\Domain\ValueObjects\LeadTime;
use App\Modules\Catalog\Domain\ValueObjects\ProductBadges;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\ValueObjects\DateRange;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use App\Modules\Shared\Domain\ValueObjects\Slug;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;

/**
 * A saved product with one variant, whose id is the product id times 10.
 *
 * @param  list<ComboSlot>  $slots
 */
function comboTestProduct(int $id, ProductType $type, array $slots = [], bool $isPublished = false, ?DateRange $availability = null): Product
{
    return Product::reconstitute(
        id: $id, type: $type, categoryId: 1, name: "Product {$id}", slug: Slug::fromString("product-{$id}"),
        shortDescription: null, description: null, leadTime: LeadTime::fromStock(), badges: ProductBadges::none(),
        isGiftable: false, isPublished: $isPublished, isAvailable: true, sort: SortOrder::first(),
        variants: [Variant::reconstitute($id * 10, 'Large', Money::fromTaka(500), 1, true, true, SortOrder::first())],
        images: [], tagIds: [], slots: $slots, availability: $availability,
    );
}

/** A choice of slot 1 as it comes from the database: choice 1 is product 1 in variant 10, and so on. */
function savedChoice(int $id, bool $isDefault = false): ComboChoice
{
    return ComboChoice::reconstitute($id, $id, $id * 10, Money::zero(), $isDefault, SortOrder::fromInt($id * 10));
}

/** "Pizza" (2 picks: choices 1, the default, and 2) and "Drink" (1 pick: choice 3). */
function familyCombo(bool $isPublished = false): Product
{
    return comboTestProduct(99, ProductType::Combo, [
        ComboSlot::reconstitute(1, 'Pizza', Quantity::of(2), SortOrder::fromInt(10), [savedChoice(1, true), savedChoice(2)]),
        ComboSlot::reconstitute(2, 'Drink', Quantity::of(1), SortOrder::fromInt(20), [savedChoice(3, true)]),
    ], $isPublished);
}

/** @return list<string> for example "Pizza x2: 1*, 2" (choice ids, * = default) */
function describeSlots(Product $combo): array
{
    return array_map(fn (ComboSlot $slot): string => "{$slot->name()} x{$slot->quantity()->value()}: ".implode(', ', array_map(
        fn (ComboChoice $choice): string => $choice->id().($choice->isDefault() ? '*' : ''),
        $slot->choices(),
    )), $combo->slots());
}

describe('slots', function (): void {
    it('adds a slot at the end', function (): void {
        $combo = familyCombo();
        $combo->addSlot(ComboSlot::create(' Dessert ', Quantity::of(1)));

        expect(describeSlots($combo))->toBe(['Pizza x2: 1*, 2', 'Drink x1: 3*', 'Dessert x1: '])
            ->and($combo->slots()[2]->sort()->value())->toBe(30);
    });

    it('changes, removes and reorders slots', function (): void {
        $combo = familyCombo();
        $combo->changeSlot(1, 'Large pizza', Quantity::of(3));
        $combo->reorderSlots([2, 1]);
        expect(describeSlots($combo))->toBe(['Drink x1: 3*', 'Large pizza x3: 1*, 2']);

        $combo->removeSlot(2);
        expect(describeSlots($combo))->toBe(['Large pizza x3: 1*, 2']);
    });

    it('allows a change of case in its own name, but not the name of another slot', function (): void {
        $combo = familyCombo();
        $combo->changeSlot(1, 'PIZZA', Quantity::of(2));

        expect(fn () => $combo->changeSlot(1, 'drink ', Quantity::of(2)))->toThrow(InvalidCombo::class, 'already has a slot')
            ->and(fn () => $combo->addSlot(ComboSlot::create('Pizza', Quantity::of(1))))->toThrow(InvalidCombo::class)
            ->and(describeSlots($combo))->toBe(['PIZZA x2: 1*, 2', 'Drink x1: 3*']);
    });

    it('needs a name of 1 to 100 characters', function (string $name): void {
        ComboSlot::create($name, Quantity::of(1));
    })->with(['', '  ', str_repeat('a', 101)])->throws(InvalidValue::class);

    it('refuses an order that is not complete, and slots of another combo', function (): void {
        $combo = familyCombo();

        expect(fn () => $combo->reorderSlots([1]))->toThrow(InvalidCombo::class)
            ->and(fn () => $combo->reorderSlots([1, 1]))->toThrow(InvalidCombo::class)
            ->and(fn () => $combo->removeSlot(77))->toThrow(InvalidCombo::class, '77');
    });

    it('belongs to combos only', function (): void {
        $pizza = comboTestProduct(1, ProductType::Standard);

        expect(fn () => $pizza->addSlot(ComboSlot::create('Pizza', Quantity::of(1))))->toThrow(InvalidCombo::class, 'not a combo')
            ->and(fn () => comboTestProduct(1, ProductType::Builder, [ComboSlot::create('Pizza', Quantity::of(1))]))->toThrow(InvalidCombo::class);
    });
});

describe('choices', function (): void {
    it('makes the first choice the default and the next ones not', function (): void {
        $slot = ComboSlot::create('Pizza', Quantity::of(1));
        $slot->addChoice(ComboChoice::of(comboTestProduct(1, ProductType::Standard), 10, Money::zero()));
        $slot->addChoice(ComboChoice::of(comboTestProduct(2, ProductType::Standard), 20, Money::fromTaka(100)));

        expect($slot->defaultChoice()?->productId())->toBe(1)
            ->and($slot->choices()[1]->isDefault())->toBeFalse()
            ->and($slot->choices()[1]->upcharge()->poisha())->toBe(10_000)
            ->and($slot->choices()[1]->sort()->value())->toBe(20);
    });

    it('accepts only a normal menu item in one of its own sizes', function (): void {
        expect(fn () => ComboChoice::of(comboTestProduct(1, ProductType::Combo), 10, Money::zero()))->toThrow(InvalidCombo::class, 'Only normal menu items')
            ->and(fn () => ComboChoice::of(comboTestProduct(1, ProductType::Builder), 10, Money::zero()))->toThrow(InvalidCombo::class)
            ->and(fn () => ComboChoice::of(comboTestProduct(1, ProductType::Standard), 20, Money::zero()))->toThrow(InvalidCombo::class, 'Choose a size');
    });

    it('offers the same item in the same size only once per slot', function (): void {
        $combo = familyCombo();
        $again = fn () => ComboChoice::of(comboTestProduct(1, ProductType::Standard), 10, Money::zero());

        expect(fn () => $combo->addSlotChoice(1, $again()))->toThrow(InvalidCombo::class, 'already offers');

        $combo->addSlotChoice(2, $again()); // another slot may
        expect($combo->slot(2)->choices())->toHaveCount(2);
    });

    it('changes the upcharge and the default', function (): void {
        $combo = familyCombo();
        $combo->changeSlotChoiceUpcharge(1, 2, Money::fromTaka(150));
        $combo->setDefaultSlotChoice(1, 2);

        expect(describeSlots($combo)[0])->toBe('Pizza x2: 1, 2*')
            ->and($combo->slot(1)->choices()[1]->upcharge()->poisha())->toBe(15_000);
    });

    it('passes the default on when it is removed', function (): void {
        $combo = familyCombo();
        $combo->removeSlotChoice(1, 1);

        expect(describeSlots($combo)[0])->toBe('Pizza x2: 2*')
            ->and(fn () => $combo->removeSlotChoice(1, 3))->toThrow(InvalidCombo::class); // it is in the other slot
    });

    it('refuses stored slots without exactly one default', function (array $choices): void {
        ComboSlot::reconstitute(1, 'Pizza', Quantity::of(1), SortOrder::first(), $choices);
    })->with([
        'none' => [fn (): array => [savedChoice(1), savedChoice(2)]],
        'two' => [fn (): array => [savedChoice(1, true), savedChoice(2, true)]],
    ])->throws(InvalidCombo::class, 'Exactly one');
});

describe('on the site', function (): void {
    it('publishes only a complete combo', function (): void {
        $empty = comboTestProduct(99, ProductType::Combo);
        expect(fn () => $empty->publish())->toThrow(InvalidCombo::class, 'at least one slot');

        $combo = familyCombo();
        $combo->addSlot(ComboSlot::create('Dessert', Quantity::of(1)));
        expect(fn () => $combo->publish())->toThrow(InvalidCombo::class, '"Dessert" has no choices')
            ->and($combo->isPublished())->toBeFalse();

        $ready = familyCombo();
        $ready->publish();
        expect($ready->isPublished())->toBeTrue();
    });

    it('stays complete while it is published', function (): void {
        $combo = familyCombo(isPublished: true);

        expect(fn () => $combo->removeSlotChoice(2, 3))->toThrow(InvalidCombo::class)
            ->and(fn () => $combo->addSlot(ComboSlot::create('Dessert', Quantity::of(1))))->toThrow(InvalidCombo::class)
            ->and(describeSlots($combo))->toBe(['Pizza x2: 1*, 2', 'Drink x1: 3*']);

        $combo->removeSlot(2);
        expect(fn () => $combo->removeSlot(1))->toThrow(InvalidCombo::class, 'at least one slot');
    });

    it('can still be loaded when it is published but empty, so the admin can repair it', function (): void {
        expect(comboTestProduct(99, ProductType::Combo, isPublished: true)->slots())->toBe([]);
    });

    it('publishes other products as before', function (): void {
        $pizza = comboTestProduct(1, ProductType::Standard);
        $pizza->publish();

        expect($pizza->isPublished())->toBeTrue();
    });
});

describe('dates', function (): void {
    it('is always available at first and can be limited and freed again', function (): void {
        $combo = familyCombo();
        $december = DateRange::between(new DateTimeImmutable('2026-12-01'), new DateTimeImmutable('2026-12-31 23:59:59'));
        expect($combo->availability())->toEqual(DateRange::always());

        $combo->limitTo($december);
        expect($combo->availability())->toBe($december);

        $combo->limitTo(DateRange::always());
        expect($combo->availability()->end())->toBeNull();
    });

    it('limits combos only', function (): void {
        $range = DateRange::between(null, new DateTimeImmutable('2026-12-31'));

        expect(fn () => comboTestProduct(1, ProductType::Standard)->limitTo($range))->toThrow(InvalidCombo::class)
            ->and(fn () => comboTestProduct(1, ProductType::Standard, availability: $range))->toThrow(InvalidCombo::class);
    });
});
