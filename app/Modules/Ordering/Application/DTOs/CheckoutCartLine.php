<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One line of the cart with the price of this moment, and what the order line has to copy.
 */
final readonly class CheckoutCartLine
{
    /**
     * @param  ?string  $variantLabel  null for a line that cannot be ordered
     * @param  ?string  $kitchenStation  null when the product is gone
     * @param  list<OrderLineOption>  $options
     * @param  ?Money  $unitPrice  null for a line that cannot be ordered
     * @param  int  $leadMinutes  from ordering until it can be ready
     * @param  ?string  $problem  why the line cannot be ordered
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
    ) {}

    public function canBeOrdered(): bool
    {
        return $this->unitPrice !== null;
    }
}
