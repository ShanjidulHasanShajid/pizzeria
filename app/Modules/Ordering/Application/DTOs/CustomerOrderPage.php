<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

final readonly class CustomerOrderPage
{
    /**
     * @param  list<CustomerOrderRow>  $items  newest first
     * @param  int  $total  on all pages
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {}
}
