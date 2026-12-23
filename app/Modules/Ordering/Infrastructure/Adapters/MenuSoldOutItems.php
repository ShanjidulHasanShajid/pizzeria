<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Catalog\Application\Queries\SoldOutProductsQuery;
use App\Modules\Customization\Application\Queries\AdminOptionQuery;
use App\Modules\Ordering\Application\Ports\SoldOutItems;

final class MenuSoldOutItems implements SoldOutItems
{
    public function __construct(
        private readonly SoldOutProductsQuery $products,
        private readonly AdminOptionQuery $options,
    ) {}

    public function products(): array
    {
        return $this->products->names();
    }

    public function options(): array
    {
        $names = [];

        foreach ($this->options->groups() as $group) {
            // Customers do not see a group that is switched off.
            if (! $group->isActive) {
                continue;
            }

            foreach ($group->options as $option) {
                if (! $option->isAvailable) {
                    $names[] = "{$option->name} ({$group->name})";
                }
            }
        }

        return $names;
    }
}
