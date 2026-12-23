<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\DTOs\ProductPreparation;
use App\Modules\Catalog\Application\Queries\ProductPreparationQuery;
use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;

/**
 * One query with two joins. It reads across the Trash on purpose: a cart line whose product was
 * just deleted must not break the checkout page.
 */
final class EloquentProductPreparationQuery implements ProductPreparationQuery
{
    public function byIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $preparations = [];

        $rows = ProductModel::withTrashed()
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->join('kitchen_stations', 'kitchen_stations.id', '=', 'categories.kitchen_station_id')
            ->whereIn('products.id', $ids)
            ->toBase()
            ->get(['products.id', 'products.lead_time_minutes', 'products.is_giftable', 'kitchen_stations.name as station']);

        foreach ($rows as $row) {
            $preparations[(int) $row->id] = new ProductPreparation((string) $row->station, (int) $row->lead_time_minutes, (bool) $row->is_giftable);
        }

        return $preparations;
    }
}
