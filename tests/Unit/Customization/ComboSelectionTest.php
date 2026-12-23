<?php

declare(strict_types=1);

use App\Modules\Customization\Domain\ValueObjects\ComboPick;
use App\Modules\Customization\Domain\ValueObjects\ComboSelection;
use App\Modules\Shared\Domain\Exceptions\InvalidValue;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

it('is the same choice whatever the order of the clicks', function (): void {
    $one = ComboSelection::of(9, [2 => [ComboPick::of(31)], 1 => [ComboPick::of(12), ComboPick::of(11, [7 => [72, 71], 5 => [51]])]], Quantity::of(1));
    $two = ComboSelection::of(9, [1 => [ComboPick::of(11, [5 => [51], 7 => [71, 72]]), ComboPick::of(12)], 2 => [ComboPick::of(31)], 3 => []], Quantity::of(4));

    expect($one->isSameChoiceAs($two))->toBeTrue()
        ->and($one->slotIds())->toBe([1, 2])
        ->and($one->picksFor(1)[0]->options())->toBe([5 => [51], 7 => [71, 72]])
        ->and($one->picksFor(3))->toBe([]);
});

it('is another choice when a pick, an answer, a count or the combo is different', function (int $comboId, array $picks): void {
    $selection = ComboSelection::of(9, [1 => [ComboPick::of(11, [5 => [51]])]], Quantity::of(1));

    expect($selection->isSameChoiceAs(ComboSelection::of($comboId, $picks, Quantity::of(1))))->toBeFalse();
})->with([
    'pick' => [9, fn (): array => [1 => [ComboPick::of(12, [5 => [51]])]]],
    'answer' => [9, fn (): array => [1 => [ComboPick::of(11, [5 => [52]])]]],
    'picked twice' => [9, fn (): array => [1 => [ComboPick::of(11, [5 => [51]]), ComboPick::of(11, [5 => [51]])]]],
    'slot' => [9, fn (): array => [2 => [ComboPick::of(11, [5 => [51]])]]],
    'combo' => [8, fn (): array => [1 => [ComboPick::of(11, [5 => [51]])]]],
]);

it('refuses ids that cannot exist and an option that was chosen twice', function (Closure $make): void {
    $make();
})->with([
    [fn () => ComboSelection::of(0, [], Quantity::of(1))],
    [fn () => ComboSelection::of(9, [0 => [ComboPick::of(1)]], Quantity::of(1))],
    [fn () => ComboPick::of(0)],
    [fn () => ComboPick::of(1, [0 => [1]])],
    [fn () => ComboPick::of(1, [5 => [51, 51]])],
])->throws(InvalidValue::class);
