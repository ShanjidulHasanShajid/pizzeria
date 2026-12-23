<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

/**
 * What an order needs to know about a product: where it is made, how long it takes, and whether it is a gift.
 */
final readonly class ProductPreparation
{
    /**
     * @param  int  $leadMinutes  from ordering until it can be ready
     */
    public function __construct(
        public string $kitchenStation,
        public int $leadMinutes,
        public bool $isGiftBox,
    ) {}
}
