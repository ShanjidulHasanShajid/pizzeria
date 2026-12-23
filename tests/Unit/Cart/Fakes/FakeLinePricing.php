<?php

declare(strict_types=1);

namespace Tests\Unit\Cart\Fakes;

use App\Modules\Cart\Application\DTOs\ComboPickInput;
use App\Modules\Cart\Application\DTOs\ComboToPrice;
use App\Modules\Cart\Application\DTOs\LineQuote;
use App\Modules\Cart\Application\DTOs\LineToPrice;
use App\Modules\Cart\Application\DTOs\PricedComboItem;
use App\Modules\Cart\Application\Ports\LinePricing;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Fixed prices per variant instead of the pricing engine. A variant without a price is sold out.
 * The same for combos: a price per combo id, and the bundle variant is the combo id times ten.
 */
final class FakeLinePricing implements LinePricing
{
    /** @var array<int, int> variant id => price in taka */
    public array $taka = [];

    /** @var array<int, int> combo id => price in taka */
    public array $comboTaka = [];

    /** How often it was asked. */
    public int $calls = 0;

    public function quote(array $lines): array
    {
        $this->calls++;

        return array_map(function (LineToPrice $line): LineQuote {
            if (! isset($this->taka[$line->variantId])) {
                return LineQuote::refused('Sold out right now.');
            }

            $price = Money::fromTaka($this->taka[$line->variantId]);

            return LineQuote::priced('Medium', [], $price, $price->multiply(Quantity::of($line->quantity)));
        }, $lines);
    }

    public function quoteCombos(array $combos): array
    {
        return array_map(function (ComboToPrice $combo): LineQuote {
            if (! isset($this->comboTaka[$combo->comboId])) {
                return LineQuote::refused('This offer is over.');
            }

            $price = Money::fromTaka($this->comboTaka[$combo->comboId]);
            $items = array_map(fn (ComboPickInput $pick): PricedComboItem => new PricedComboItem(
                $pick->slotId, "Slot {$pick->slotId}", $pick->choiceId, $pick->choiceId, "Item {$pick->choiceId}", 'Large', 1, Money::zero(), [], $pick->options,
            ), $combo->picks);

            return LineQuote::combo($combo->comboId * 10, $items, $price, $price->multiply(Quantity::of($combo->quantity)));
        }, $combos);
    }
}
