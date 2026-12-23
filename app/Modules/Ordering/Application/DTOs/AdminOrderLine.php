<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class AdminOrderLine
{
    /**
     * @param  list<OrderLineOption>  $options
     * @param  Money  $unitPrice  with the options
     * @param  list<OrderComboItem>  $comboItems
     */
    public function __construct(
        public string $productName,
        public string $variantLabel,
        public array $options,
        public ?string $note,
        public Money $unitPrice,
        public int $quantity,
        public Money $lineTotal,
        public array $comboItems = [],
    ) {}
}
