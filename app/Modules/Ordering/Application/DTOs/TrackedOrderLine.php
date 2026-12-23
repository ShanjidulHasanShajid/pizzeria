<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class TrackedOrderLine
{
    /**
     * @param  list<string>  $options  for example "Crust: Thin"
     * @param  list<string>  $comboItems  for example "2 × Margherita, Large (Crust: Thin)"
     */
    public function __construct(
        public string $productName,
        public string $variantLabel,
        public array $options,
        public ?string $note,
        public int $quantity,
        public Money $lineTotal,
        public array $comboItems = [],
    ) {}
}
