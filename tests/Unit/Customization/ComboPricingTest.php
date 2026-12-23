<?php

declare(strict_types=1);

use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Enums\PriceMode;
use App\Modules\Customization\Domain\Enums\PricingFailureReason;
use App\Modules\Customization\Domain\Exceptions\PricingFailed;
use App\Modules\Customization\Domain\Services\PricingEngine;
use App\Modules\Customization\Domain\ValueObjects\ComboPick;
use App\Modules\Customization\Domain\ValueObjects\ComboSelection;
use App\Modules\Customization\Domain\ValueObjects\PricedCombo;
use App\Modules\Customization\Domain\ValueObjects\PricedComboItem;
use App\Modules\Customization\Domain\ValueObjects\PricingCombo;
use App\Modules\Customization\Domain\ValueObjects\PricingComboChoice;
use App\Modules\Customization\Domain\ValueObjects\PricingComboSlot;
use App\Modules\Customization\Domain\ValueObjects\PricingProduct;
use App\Modules\Customization\Domain\ValueObjects\PricingVariant;
use App\Modules\Customization\Domain\ValueObjects\SelectionRules;
use App\Modules\Shared\Domain\ValueObjects\DateRange;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;

/*
| "Family Combo" (product 90), bundle price ৳2,500:
| Slot 1 "Pizzas", 2 picks: choice 11 Margherita Large ৳1,250 (default), choice 12 Pepperoni Large ৳1,450 (+৳100).
| Slot 2 "Wings", 1 pick: choice 21 Wings 6 pcs ৳420 (default).
| The wings have a required group 5 "Flavour" (BBQ ৳0, Truffle ৳30) and an optional group 6 "Dips" (Garlic ৳40).
*/
beforeEach(function (): void {
    $item = fn (int $id, string $name, string $size, int $taka, bool $isPublished = true, bool $isAvailable = true, bool $isSizeAvailable = true): PricingProduct => new PricingProduct(
        $id, $name, $isPublished, $isAvailable, [new PricingVariant($id * 10, $size, Money::fromTaka($taka), null, $isSizeAvailable)],
    );
    $this->item = $item;
    /** @param  array<string, mixed>  $changes */
    $this->combo = function (array $changes = []) use ($item): PricingCombo {
        $margherita = array_key_exists('margherita', $changes) ? $changes['margherita'] : $item(1, 'Margherita', 'Large', 1250);

        return new PricingCombo(
            90, 'Family Combo', $changes['isPublished'] ?? true, $changes['isAvailable'] ?? true,
            new PricingVariant(900, 'Bundle', Money::fromTaka($changes['price'] ?? 2500), null, $changes['isBundleAvailable'] ?? true),
            $changes['dates'] ?? DateRange::always(),
            $changes['slots'] ?? [
                new PricingComboSlot(1, 'Pizzas', Quantity::of(2), [
                    new PricingComboChoice(11, $margherita, 10, Money::fromTaka($changes['defaultUpcharge'] ?? 0), true),
                    new PricingComboChoice(12, $item(2, 'Pepperoni', 'Large', 1450), 20, Money::fromTaka(100), false),
                ]),
                new PricingComboSlot(2, 'Wings', Quantity::of(1), [new PricingComboChoice(21, $item(3, 'Wings', '6 pcs', 420), 30, Money::zero(), true)]),
            ],
        );
    };

    $option = fn (int $id, string $name, int $taka, bool $isAvailable = true): Option => Option::reconstitute(
        $id, $name, null, false, $isAvailable, SortOrder::fromInt($id), PriceMode::Flat, Money::fromTaka($taka), [],
    );
    $this->groups = [
        OptionGroup::reconstitute(5, 'Wing flavours', 'Flavour', null, true, SortOrder::fromInt(10), [$option(51, 'BBQ', 0), $option(52, 'Truffle', 30), $option(53, 'Mango', 0, false)]),
        OptionGroup::reconstitute(6, 'Dips', 'Dips', null, true, SortOrder::fromInt(20), [$option(61, 'Garlic', 40)]),
    ];
    $this->attachments = [
        ProductOptionGroup::reconstitute(1, 3, 5, SelectionRules::exactlyOne(), SortOrder::fromInt(10)),
        ProductOptionGroup::reconstitute(2, 3, 6, SelectionRules::upTo(3), SortOrder::fromInt(20)),
    ];

    $this->picks = fn (): array => [1 => [ComboPick::of(11), ComboPick::of(11)], 2 => [ComboPick::of(21, [5 => [51]])]];
    $this->price = fn (?array $picks = null, ?PricingCombo $combo = null, int $quantity = 1, string $now = '2026-12-23 12:00'): PricedCombo => (new PricingEngine)->priceCombo(
        $combo ?? ($this->combo)(), ComboSelection::of(90, $picks ?? ($this->picks)(), Quantity::of($quantity)), $this->attachments, $this->groups, new DateTimeImmutable($now),
    );
    $this->refusal = function (?array $picks = null, ?PricingCombo $combo = null, string $now = '2026-12-23 12:00'): PricingFailed {
        try {
            ($this->price)($picks, $combo, now: $now);
        } catch (PricingFailed $failed) {
            return $failed;
        }

        throw new RuntimeException('This combo must be refused.');
    };
});

describe('the price', function (): void {
    it('is the bundle price, whatever the items cost on their own', function (): void {
        $priced = ($this->price)();

        expect($priced->unitPrice()->poisha())->toBe(250_000)
            ->and($priced->bundlePrice()->poisha())->toBe(250_000)
            ->and($priced->variantId())->toBe(900)
            ->and(array_map(fn (PricedComboItem $item): string => "{$item->slotName()}: {$item->productName()}, {$item->variantLabel()}", $priced->items()))
            ->toBe(['Pizzas: Margherita, Large', 'Pizzas: Margherita, Large', 'Wings: Wings, 6 pcs']);
    });

    it('adds the upcharge of every pick', function (): void {
        $twice = [1 => [ComboPick::of(12), ComboPick::of(12)], 2 => [ComboPick::of(21, [5 => [51]])]];
        $once = [1 => [ComboPick::of(11), ComboPick::of(12)], 2 => [ComboPick::of(21, [5 => [51]])]];

        expect(($this->price)($once)->unitPrice()->poisha())->toBe(260_000)
            ->and(($this->price)($twice)->unitPrice()->poisha())->toBe(270_000);
    });

    it('adds required options and multiplies by the quantity', function (): void {
        $priced = ($this->price)([1 => [ComboPick::of(11), ComboPick::of(12)], 2 => [ComboPick::of(21, [5 => [52]])]], quantity: 3);

        expect($priced->unitPrice()->poisha())->toBe(263_000)
            ->and($priced->lineTotal()->poisha())->toBe(789_000)
            ->and($priced->items()[2]->options()[0]->optionName())->toBe('Truffle')
            ->and($priced->items()[2]->extra()->poisha())->toBe(3_000);
    });
});

describe('the rules', function (): void {
    it('wants every slot filled exactly', function (array $picks, int $slotId, string $message): void {
        $refusal = ($this->refusal)($picks);

        expect($refusal->reason)->toBe(PricingFailureReason::ComboSlotNotFilled)
            ->and($refusal->comboSlotId)->toBe($slotId)
            ->and($refusal->getMessage())->toBe($message);
    })->with([
        'nothing' => [fn (): array => [], 1, 'Pizzas: choose exactly 2.'],
        'one pizza' => [fn (): array => [1 => [ComboPick::of(11)]], 1, 'Pizzas: choose exactly 2.'],
        'three pizzas' => [fn (): array => [1 => [ComboPick::of(11), ComboPick::of(11), ComboPick::of(12)]], 1, 'Pizzas: choose exactly 2.'],
        'no wings' => [fn (): array => [1 => [ComboPick::of(11), ComboPick::of(11)]], 2, 'Wings: choose exactly 1.'],
    ]);

    it('refuses a choice of another slot, an unknown slot and another combo', function (): void {
        expect(($this->refusal)([1 => [ComboPick::of(11), ComboPick::of(21)]])->reason)->toBe(PricingFailureReason::ChoiceNotInSlot)
            ->and(($this->refusal)([7 => [ComboPick::of(11)]] + ($this->picks)())->reason)->toBe(PricingFailureReason::UnknownComboSlot)
            ->and(fn () => (new PricingEngine)->priceCombo(($this->combo)(), ComboSelection::of(91, [], Quantity::of(1)), [], [], new DateTimeImmutable))
            ->toThrow(PricingFailed::class, 'another product');
    });

    it('asks for the required options of an item', function (): void {
        $refusal = ($this->refusal)([1 => [ComboPick::of(11), ComboPick::of(11)], 2 => [ComboPick::of(21)]]);

        expect($refusal->reason)->toBe(PricingFailureReason::MissingRequiredGroup)
            ->and($refusal->getMessage())->toBe('Wings: Please choose: Flavour.')
            ->and($refusal->optionGroupId)->toBe(5)
            ->and($refusal->comboSlotId)->toBe(2);
    });

    it('does not offer optional extras and sold-out options', function (array $options, PricingFailureReason $reason): void {
        expect(($this->refusal)([1 => [ComboPick::of(11), ComboPick::of(11)], 2 => [ComboPick::of(21, $options)]])->reason)->toBe($reason);
    })->with([
        'a dip' => [[5 => [51], 6 => [61]], PricingFailureReason::GroupNotOffered],
        'a sold-out flavour' => [[5 => [53]], PricingFailureReason::OptionSoldOut],
    ]);

    it('refuses the combo when a chosen item cannot be ordered', function (Closure $margherita, PricingFailureReason $reason): void {
        $combo = ($this->combo)(['margherita' => $margherita->call($this)]);

        expect(($this->refusal)(null, $combo)->reason)->toBe($reason)
            // The other pizza still works.
            ->and(($this->price)([1 => [ComboPick::of(12), ComboPick::of(12)], 2 => [ComboPick::of(21, [5 => [51]])]], $combo)->unitPrice()->poisha())->toBe(270_000);
    })->with([
        'sold out' => [fn () => ($this->item)(1, 'Margherita', 'Large', 1250, isAvailable: false), PricingFailureReason::ProductSoldOut],
        'size sold out' => [fn () => ($this->item)(1, 'Margherita', 'Large', 1250, isSizeAvailable: false), PricingFailureReason::VariantSoldOut],
        'hidden' => [fn () => ($this->item)(1, 'Margherita', 'Large', 1250, isPublished: false), PricingFailureReason::ProductUnpublished],
        'deleted' => [fn () => null, PricingFailureReason::ChoiceNotOffered],
        'size deleted' => [fn () => new PricingProduct(1, 'Margherita', true, true, []), PricingFailureReason::ChoiceNotOffered],
    ]);

    it('refuses a combo that is hidden, sold out or not ready', function (array $changes, PricingFailureReason $reason): void {
        expect(($this->refusal)(null, ($this->combo)($changes))->reason)->toBe($reason);
    })->with([
        [['isPublished' => false], PricingFailureReason::ProductUnpublished],
        [['isAvailable' => false], PricingFailureReason::ProductSoldOut],
        [['isBundleAvailable' => false], PricingFailureReason::ProductSoldOut],
        [['slots' => []], PricingFailureReason::ComboNotReady],
    ]);

    it('sells a limited offer only between its dates', function (string $now, bool $isOffered): void {
        $combo = ($this->combo)(['dates' => DateRange::between(new DateTimeImmutable('2026-12-01 00:00'), new DateTimeImmutable('2026-12-31 23:59:59'))]);

        $isOffered
            ? expect(($this->price)(null, $combo, now: $now)->unitPrice()->poisha())->toBe(250_000)
            : expect(($this->refusal)(null, $combo, $now)->reason)->toBe(PricingFailureReason::ComboOutsideDates);
    })->with([
        ['2026-11-30 23:59:59', false], ['2026-12-01 00:00:00', true], ['2026-12-31 23:59:59', true], ['2027-01-01 00:00:00', false],
    ]);
});

describe('you save', function (): void {
    it('compares the default choices with the bundle price', function (): void {
        // 2 x 1,250 + 420 = 2,920, minus 2,500
        expect((new PricingEngine)->comboSavings(($this->combo)())->poisha())->toBe(42_000);
    });

    it('counts the upcharge of a default choice, so it never promises too much', function (): void {
        // with 2 x 100 upcharge the combo costs 2,700
        expect((new PricingEngine)->comboSavings(($this->combo)(['defaultUpcharge' => 100]))->poisha())->toBe(22_000);
    });

    it('is zero when nothing is saved or nothing can be compared', function (array $changes): void {
        expect((new PricingEngine)->comboSavings(($this->combo)($changes))->isZero())->toBeTrue();
    })->with([
        'same price' => [['price' => 2920]],
        'more expensive' => [['price' => 3500]],
        'a default item is deleted' => [['margherita' => null]],
        'no slots' => [['slots' => []]],
    ]);
});
