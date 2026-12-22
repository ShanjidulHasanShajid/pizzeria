<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class PlacedOrder
{
    /**
     * @param  bool  $isNew  false when this checkout was already placed (double click, refresh)
     */
    public function __construct(
        public string $number,
        public bool $isNew,
    ) {}
}
