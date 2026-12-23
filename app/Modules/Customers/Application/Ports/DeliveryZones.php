<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Ports;

/**
 * Where we deliver at the moment (Ordering owns the zones).
 */
interface DeliveryZones
{
    /**
     * @return array<int, string> zone id => name
     */
    public function names(): array;
}
