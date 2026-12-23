<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Queries;

use App\Modules\Catalog\Application\Queries\SoldOutProductsQuery;
use Illuminate\Database\Eloquent\Builder;

final class EloquentSoldOutProductsQuery implements SoldOutProductsQuery
{
    public function __construct(private readonly StorefrontReader $reader) {}

    public function names(): array
    {
        return array_values($this->reader->visibleProducts()
            ->where(function (Builder $soldOut): void {
                $soldOut->where('is_available', false)
                    ->orWhereDoesntHave('variants', fn (Builder $variants) => $variants->where('is_available', true));
            })
            ->orderBy('sort')
            ->orderBy('id')
            ->pluck('name')
            ->all());
    }
}
