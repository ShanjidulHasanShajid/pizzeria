<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

/**
 * What customers see as sold out at the moment (Catalog and Customization own it).
 */
interface SoldOutItems
{
    /**
     * @return list<string> names
     */
    public function products(): array;

    /**
     * @return list<string> names with their group: "Garlic mayo (Dips)"
     */
    public function options(): array;
}
