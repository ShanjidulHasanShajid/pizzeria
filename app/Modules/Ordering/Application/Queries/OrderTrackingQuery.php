<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Queries;

use App\Modules\Ordering\Application\DTOs\TrackedOrder;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\ValueObjects\PhoneNumber;

interface OrderTrackingQuery
{
    /** Null when there is no order with this number, or it has another phone number. */
    public function find(OrderNumber $number, PhoneNumber $phone): ?TrackedOrder;
}
