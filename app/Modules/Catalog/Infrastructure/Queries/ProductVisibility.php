<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Infrastructure\Persistence\Models\Product as ProductModel;
use App\Modules\Shared\Application\Ports\Clock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The rule "what may a customer see?" lives here and nowhere else.
 */
final class ProductVisibility
{
    public function __construct(private readonly Clock $clock) {}

    /**
     * What the shop pages show: published products, and of the limited offers only those that run now.
     *
     * @return Builder<ProductModel>
     */
    public function visibleProducts(): Builder
    {
        $now = $this->clock->now();

        return $this->publishedProducts()
            ->where(fn (Builder $start) => $start->whereNull('available_from')->orWhere('available_from', '<=', $now))
            ->where(fn (Builder $end) => $end->whereNull('available_until')->orWhere('available_until', '>=', $now));
    }

    /**
     * Published products that are not deleted and have at least one variant, in an active category that is
     * not deleted (for a sub-category: whose parent is active too). Also limited offers that do not run now:
     * the cart must be able to say why it refuses one.
     *
     * @return Builder<ProductModel>
     */
    public function publishedProducts(): Builder
    {
        return ProductModel::query()
            ->where('is_published', true)
            ->whereHas('variants')
            ->whereHas('category', fn (Builder $category) => $this->onlyVisible($category));
    }

    /**
     * Active categories that are not deleted; for a sub-category the parent must be active too.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $categories
     * @return Builder<TModel>
     */
    public function onlyVisible(Builder $categories): Builder
    {
        return $categories->where('is_active', true)
            ->where(function (Builder $topLevelOrActiveParent): void {
                $topLevelOrActiveParent->whereNull('parent_id')
                    ->orWhereHas('parent', fn (Builder $parent) => $parent->where('is_active', true));
            });
    }
}
