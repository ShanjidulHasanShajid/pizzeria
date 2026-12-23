<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Adapters;

use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;

/**
 * The same zones as in the checkout form.
 */
final class OrderingDeliveryZones implements DeliveryZones
{
    public function __construct(private readonly CheckoutOptionsQuery $options) {}

    public function names(): array
    {
        $names = [];

        foreach ($this->options->current()->zones as $zone) {
            $names[$zone->id] = $zone->name;
        }

        return $names;
    }
}
