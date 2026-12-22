<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Queries;

use App\Modules\Ordering\Application\DTOs\Branch;
use App\Modules\Ordering\Application\DTOs\CheckoutOptions;
use App\Modules\Ordering\Application\DTOs\DeliveryZoneOption;
use App\Modules\Ordering\Application\Ports\Branches;
use App\Modules\Ordering\Application\Queries\CheckoutOptionsQuery;
use App\Modules\Ordering\Infrastructure\Persistence\Models\DeliveryZone;
use App\Modules\Shared\Domain\ValueObjects\Money;

final class EloquentCheckoutOptionsQuery implements CheckoutOptionsQuery
{
    public function __construct(private readonly Branches $branches) {}

    public function current(): CheckoutOptions
    {
        $active = array_values(array_filter($this->branches->all(), fn (Branch $branch): bool => $branch->isActive));
        $zones = [];

        $rows = DeliveryZone::query()
            ->where('is_active', true)
            ->whereIn('location_id', array_map(fn (Branch $branch): int => $branch->id, $active))
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        foreach ($rows as $zone) {
            $zones[] = new DeliveryZoneOption($zone->id, $zone->name, Money::fromPoisha($zone->fee), Money::fromPoisha($zone->min_order));
        }

        return new CheckoutOptions(
            $zones,
            array_values(array_filter($active, fn (Branch $branch): bool => $branch->isPickupAvailable)),
        );
    }
}
