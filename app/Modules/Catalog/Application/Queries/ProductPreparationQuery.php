<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Queries;

use App\Modules\Catalog\Application\DTOs\ProductPreparation;

/**
 * For the checkout: kitchen station and lead time.
 */
interface ProductPreparationQuery
{
    /**
     * Also hidden products and products in the Trash. Unknown ids are left out.
     *
     * @param  list<int>  $ids
     * @return array<int, ProductPreparation> product id => preparation
     */
    public function byIds(array $ids): array;
}
