<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class CustomerOrderInput
{
    /**
     * @param  int  $userId  the customer who is logged in
     * @param  string  $number  as it stands in the address of the page
     */
    public function __construct(
        public int $userId,
        public string $number,
    ) {}
}
