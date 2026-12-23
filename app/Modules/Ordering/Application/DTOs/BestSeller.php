<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class BestSeller
{
    /**
     * @param  int  $quantity  pieces, not orders
     */
    public function __construct(
        public string $productName,
        public int $quantity,
    ) {}
}
