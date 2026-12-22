<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

/**
 * Where a product is made and how long it takes.
 */
final readonly class ProductPreparation
{
    /**
     * @param  int  $leadMinutes  from ordering until it can be ready
     */
    public function __construct(
        public string $kitchenStation,
        public int $leadMinutes,
    ) {}
}
