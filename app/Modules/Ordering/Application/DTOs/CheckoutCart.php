<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * The cart of this visitor, priced at this moment.
 */
final readonly class CheckoutCart
{
    /**
     * @param  list<CheckoutCartLine>  $lines
     */
    public function __construct(public array $lines) {}

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function hasUnavailableLines(): bool
    {
        foreach ($this->lines as $line) {
            if (! $line->canBeOrdered()) {
                return true;
            }
        }

        return false;
    }

    /** Then the checkout asks who it is for. */
    public function hasGiftBox(): bool
    {
        return array_any($this->lines, fn (CheckoutCartLine $line): bool => $line->isGiftBox);
    }

    /** Of the lines that can be ordered. */
    public function subtotal(): Money
    {
        $subtotal = Money::zero();

        foreach ($this->lines as $line) {
            $subtotal = $subtotal->add($line->lineTotal() ?? Money::zero());
        }

        return $subtotal;
    }

    /** The slowest item decides. Items from stock have 0. */
    public function longestLeadMinutes(): int
    {
        return array_reduce($this->lines, fn (int $longest, CheckoutCartLine $line): int => max($longest, $line->leadMinutes), 0);
    }
}
