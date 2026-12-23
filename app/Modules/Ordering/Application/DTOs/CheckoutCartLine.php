<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * One line of the cart with the price of this moment, and what the order line has to copy.
 */
final readonly class CheckoutCartLine
{
    /**
     * @param  ?string  $variantLabel  null for a combo and for a line that cannot be ordered
     * @param  ?string  $kitchenStation  null when the product is gone; not used for a combo
     * @param  list<OrderLineOption>  $options
     * @param  ?Money  $unitPrice  null for a line that cannot be ordered
     * @param  int  $leadMinutes  from ordering until it can be ready; for a combo that of its slowest item
     * @param  ?string  $problem  why the line cannot be ordered
     * @param  ?LineChoice  $choice  the ids behind the texts, for ordering the same again; null for a combo
     * @param  list<OrderComboItem>  $comboItems  what was picked in a combo; empty for a normal product
     */
    public function __construct(
        public int $productId,
        public string $productName,
        public ?string $variantLabel,
        public ?string $kitchenStation,
        public array $options,
        public ?string $note,
        public int $quantity,
        public ?Money $unitPrice,
        public int $leadMinutes,
        public ?string $problem,
        public ?LineChoice $choice = null,
        public array $comboItems = [],
        public bool $isGiftBox = false,
    ) {}

    /** Null for a line that cannot be ordered. */
    public function lineTotal(): ?Money
    {
        return $this->unitPrice?->multiply(Quantity::of($this->quantity));
    }

    /** A combo that can be ordered always has items. */
    public function isCombo(): bool
    {
        return $this->comboItems !== [];
    }

    public function canBeOrdered(): bool
    {
        return $this->unitPrice !== null;
    }
}
