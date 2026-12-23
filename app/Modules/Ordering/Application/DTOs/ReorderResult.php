<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class ReorderResult
{
    /**
     * @param  int  $added  lines that are in the cart now
     * @param  list<string>  $problems  one text for every line that is not
     */
    public function __construct(
        public int $added,
        public array $problems,
    ) {}
}
