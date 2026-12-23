<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class KitchenTicketLine
{
    /**
     * @param  list<string>  $options  for example "Crust: Thin"
     */
    public function __construct(
        public int $quantity,
        public string $productName,
        public string $variantLabel,
        public array $options,
        public ?string $note,
    ) {}
}
