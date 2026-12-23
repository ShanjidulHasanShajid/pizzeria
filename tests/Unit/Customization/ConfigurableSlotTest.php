<?php

declare(strict_types=1);

use App\Modules\Customization\Application\DTOs\ConfigurableChoice;
use App\Modules\Customization\Application\DTOs\ConfigurableSlot;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * @param  list<array{0: bool, 1: bool}>  $choices  is default, is available; their ids are 1, 2, 3 ...
 */
function slotToFill(array $choices): ConfigurableSlot
{
    return new ConfigurableSlot(5, 'Pizzas', 2, array_map(
        fn (array $choice, int $index): ConfigurableChoice => new ConfigurableChoice($index + 1, 'Pizza', 'Large', null, null, Money::zero(), $choice[0], $choice[1], []),
        $choices, array_keys($choices),
    ));
}

it('starts with the default, or with the first one that can be ordered', function (array $choices, ?int $startId): void {
    expect(slotToFill($choices)->startChoice()?->id)->toBe($startId);
})->with([
    'the default' => [[[false, true], [true, true]], 2],
    'the default is sold out' => [[[false, false], [true, false], [false, true]], 3],
    'everything is sold out' => [[[true, false]], null],
    'nothing to choose from' => [[], null],
]);

it('knows only its own choices', function (): void {
    $slot = slotToFill([[true, true]]);

    expect($slot->choice(1)?->label())->toBe('Pizza, Large')
        ->and($slot->choice(2))->toBeNull()
        ->and($slot->choice(null))->toBeNull();
});
