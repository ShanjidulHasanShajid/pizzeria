<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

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

    /** Of the lines that can be ordered. */
    public function subtotal(): Money
    {
        $subtotal = Money::zero();

        foreach ($this->lines as $line) {
            if ($line->unitPrice !== null) {
                $subtotal = $subtotal->add($line->unitPrice->multiply(Quantity::of($line->quantity)));
            }
        }

        return $subtotal;
    }

    /**
     * @return list<int> one for every line
     */
    public function leadMinutes(): array
    {
        return array_map(fn (CheckoutCartLine $line): int => $line->leadMinutes, $this->lines);
    }
}
