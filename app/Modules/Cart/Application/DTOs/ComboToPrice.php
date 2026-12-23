<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\DTOs;

use App\Modules\Cart\Domain\ValueObjects\ComboPick;
use App\Modules\Cart\Domain\ValueObjects\ComboPicks;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * One combo to be priced: only ids and a quantity.
 */
final readonly class ComboToPrice
{
    /**
     * @param  list<ComboPickInput>  $picks
     */
    public function __construct(
        public int $comboId,
        public array $picks,
        public int $quantity,
    ) {}

    public static function fromPicks(int $comboId, ComboPicks $picks, Quantity $quantity): self
    {
        return new self($comboId, array_map(
            fn (ComboPick $pick): ComboPickInput => new ComboPickInput($pick->slotId(), $pick->choiceId(), $pick->options()->toArray()),
            $picks->all(),
        ), $quantity->value());
    }
}
