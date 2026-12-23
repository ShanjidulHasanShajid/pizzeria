<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Queries;

interface SoldOutProductsQuery
{
    /**
     * Names of the products that customers see as "Sold out": switched off, or without a size that
     * can be ordered. Hidden products are not in it. In the order of the menu.
     *
     * @return list<string>
     */
    public function names(): array;
}
