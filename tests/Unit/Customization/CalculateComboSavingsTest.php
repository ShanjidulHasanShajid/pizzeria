<?php

declare(strict_types=1);

use App\Modules\Customization\Application\UseCases\CalculateComboSavings;
use App\Modules\Customization\Domain\Services\PricingEngine;
use App\Modules\Customization\Domain\ValueObjects\PricingCombo;
use App\Modules\Customization\Domain\ValueObjects\PricingComboChoice;
use App\Modules\Customization\Domain\ValueObjects\PricingComboSlot;
use App\Modules\Customization\Domain\ValueObjects\PricingProduct;
use App\Modules\Customization\Domain\ValueObjects\PricingVariant;
use App\Modules\Shared\Domain\ValueObjects\DateRange;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Tests\Unit\Customization\Fakes\InMemoryPricingComboSource;

it('answers every combo that was asked for, zero when nothing is saved', function (): void {
    $variant = fn (int $taka): PricingVariant => new PricingVariant(10, 'Large', Money::fromTaka($taka), null, true);
    $combo = fn (int $id, int $taka, array $slots): PricingCombo => new PricingCombo($id, "Combo {$id}", true, true, $variant($taka), DateRange::always(), $slots);
    $pizzas = new PricingComboSlot(1, 'Pizzas', Quantity::of(2), [
        new PricingComboChoice(11, new PricingProduct(1, 'Margherita', true, true, [$variant(1000)]), 10, Money::zero(), true),
    ]);

    $combos = new InMemoryPricingComboSource;
    $combos->add($combo(90, 1700, [$pizzas]));
    $combos->add($combo(91, 2400, [$pizzas])); // dearer than two pizzas
    $combos->add($combo(92, 500, []));         // nothing in it yet
    $calculate = new CalculateComboSavings($combos, new PricingEngine);

    expect(array_map(fn (Money $money): int => $money->poisha(), $calculate->handle([90, 91, 92, 99])))
        ->toBe([90 => 30_000, 91 => 0, 92 => 0, 99 => 0])
        ->and($calculate->handle([]))->toBe([]);
});
