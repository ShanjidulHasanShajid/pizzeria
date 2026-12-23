<?php

declare(strict_types=1);

use App\Modules\Customization\Application\DTOs\ComboPickInput;
use App\Modules\Customization\Application\DTOs\PricedComboItemView;
use App\Modules\Customization\Application\DTOs\QuoteComboInput;
use App\Modules\Customization\Application\DTOs\QuotedCombo;
use App\Modules\Customization\Application\UseCases\QuoteCombos;
use App\Modules\Customization\Domain\Entities\Option;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Services\PricingEngine;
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
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Customization\Fakes\InMemoryOptionGroupRepository;
use Tests\Unit\Customization\Fakes\InMemoryPricingComboSource;
use Tests\Unit\Customization\Fakes\InMemoryProductOptionGroupRepository;

/*
| 23 December, noon. "Family Combo" (90), ৳2,500: slot 1 "Pizzas", 2 picks: Margherita (choice 11) or
| Pepperoni (choice 12, +৳100). Slot 2 "Wings": choice 21 with a required flavour: BBQ (option 1, ৳0) or
| Truffle (option 2, ৳30). "Eid Combo" (91), ৳900, has the slot 3 with the same wings and ended yesterday.
*/
beforeEach(function (): void {
    $item = fn (int $id, string $name): PricingProduct => new PricingProduct($id, $name, true, true, [new PricingVariant($id * 10, 'Large', Money::fromTaka(1000), null, true)]);
    $combo = fn (int $id, string $name, int $taka, DateRange $dates, array $slots): PricingCombo => new PricingCombo($id, $name, true, true, new PricingVariant($id * 10, 'Bundle', Money::fromTaka($taka), null, true), $dates, $slots);
    $wings = new PricingComboChoice(21, $item(3, 'Wings'), 30, Money::zero(), true);

    $combos = new InMemoryPricingComboSource;
    $combos->add($combo(90, 'Family Combo', 2500, DateRange::always(), [
        new PricingComboSlot(1, 'Pizzas', Quantity::of(2), [
            new PricingComboChoice(11, $item(1, 'Margherita'), 10, Money::zero(), true),
            new PricingComboChoice(12, $item(2, 'Pepperoni'), 20, Money::fromTaka(100), false),
        ]),
        new PricingComboSlot(2, 'Wings', Quantity::of(1), [$wings]),
    ]));
    $combos->add($combo(91, 'Eid Combo', 900, DateRange::between(null, new DateTimeImmutable('2026-12-22 23:59')), [new PricingComboSlot(3, 'Wings', Quantity::of(1), [$wings])]));

    $groups = new InMemoryOptionGroupRepository;
    $flavour = OptionGroup::create('Wing flavours', 'Flavour', SortOrder::first());
    $flavour->addOption(Option::withFlatPrice('BBQ', Money::zero(), SortOrder::first()));
    $flavour->addOption(Option::withFlatPrice('Truffle', Money::fromTaka(30), SortOrder::fromInt(20)));
    $groups->save($flavour);
    $attachments = new InMemoryProductOptionGroupRepository;
    $attachments->save(ProductOptionGroup::attach(3, 1, SelectionRules::exactlyOne(), SortOrder::first()));

    $this->clock = FrozenClock::at('2026-12-23 12:00');
    $useCase = new QuoteCombos($combos, $attachments, $groups, new PricingEngine, $this->clock);

    /** @return array<int, QuotedCombo> */
    $this->quote = fn (array $inputs): array => $useCase->handle($inputs);
    $this->wings = fn (int $option = 1, int $slot = 2): ComboPickInput => new ComboPickInput($slot, 21, [1 => [$option]]);
});

it('prices several combos and keeps their keys', function (): void {
    $quotes = ($this->quote)([
        4 => new QuoteComboInput(90, [new ComboPickInput(1, 11), new ComboPickInput(1, 12), ($this->wings)(2)], 2),
        7 => new QuoteComboInput(90, [new ComboPickInput(1, 11), new ComboPickInput(1, 11), ($this->wings)()], 1),
    ]);

    expect(array_keys($quotes))->toBe([4, 7])
        ->and($quotes[4]->combo->unitPrice->poisha())->toBe(263_000)
        ->and($quotes[4]->combo->lineTotal->poisha())->toBe(526_000)
        ->and($quotes[4]->combo->variantId)->toBe(900)
        ->and($quotes[7]->combo->lineTotal->poisha())->toBe(250_000);
});

it('counts equal items instead of repeating them', function (): void {
    $items = fn (ComboPickInput ...$pizzas): array => array_map(
        fn (PricedComboItemView $item): string => "{$item->quantity} {$item->productName}",
        ($this->quote)([new QuoteComboInput(90, [...$pizzas, ($this->wings)()], 1)])[0]->combo->items,
    );

    expect($items(new ComboPickInput(1, 11), new ComboPickInput(1, 11)))->toBe(['2 Margherita', '1 Wings'])
        ->and($items(new ComboPickInput(1, 12), new ComboPickInput(1, 11)))->toBe(['1 Margherita', '1 Pepperoni', '1 Wings']);
});

it('answers with a problem and still prices the others', function (): void {
    $good = [new ComboPickInput(1, 11), new ComboPickInput(1, 11), ($this->wings)()];
    $quotes = ($this->quote)([
        new QuoteComboInput(99, $good, 1),                                                          // no such combo
        new QuoteComboInput(91, [($this->wings)(slot: 3)], 1),                                      // over since yesterday
        new QuoteComboInput(90, [new ComboPickInput(1, 11), ($this->wings)()], 1),                  // one pizza missing
        new QuoteComboInput(90, [new ComboPickInput(1, 11), new ComboPickInput(1, 11), new ComboPickInput(2, 21)], 1), // no flavour
        new QuoteComboInput(90, [new ComboPickInput(1, 21), new ComboPickInput(1, 11), ($this->wings)()], 1), // wings as a pizza
        new QuoteComboInput(90, $good, 21),
        new QuoteComboInput(90, $good, 1),
    ]);

    expect($quotes[0]->problem)->toBe('This item is no longer on the menu.')
        ->and($quotes[1]->problem)->toContain('limited offer')
        ->and($quotes[2]->problem)->toBe('Pizzas: choose exactly 2.')
        ->and($quotes[3]->problem)->toContain('Flavour')
        ->and($quotes[4]->problem)->toContain('not offered here')
        ->and($quotes[5]->problem)->toContain('between 1 and 20')
        ->and($quotes[6]->problem)->toBeNull();
});

it('says in which slot and which option group the problem is', function (): void {
    $quotes = ($this->quote)([
        new QuoteComboInput(90, [new ComboPickInput(1, 11), ($this->wings)()], 1),
        new QuoteComboInput(90, [new ComboPickInput(1, 11), new ComboPickInput(1, 11), new ComboPickInput(2, 21)], 1),
        new QuoteComboInput(91, [($this->wings)(slot: 3)], 1),
    ]);

    expect(array_map(fn (QuotedCombo $quote): array => [$quote->slotId, $quote->optionGroupId], $quotes))->toBe([[1, null], [2, 1], [null, null]]);
});

it('sells a limited offer while it runs', function (): void {
    $this->clock->advance('-1 day');

    expect(($this->quote)([new QuoteComboInput(91, [($this->wings)(slot: 3)], 1)])[0]->combo->unitPrice->poisha())->toBe(90_000);
});

it('answers nothing with nothing', function (): void {
    expect(($this->quote)([]))->toBe([]);
});
