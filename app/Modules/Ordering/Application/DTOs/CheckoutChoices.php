<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\Enums\OrderType;

/**
 * What the customer chose so far. Never a price.
 */
final readonly class CheckoutChoices
{
    /**
     * @param  ?int  $locationId  for pickup; ignored for delivery, where the zone decides
     * @param  ?int  $zoneId  for delivery; ignored for pickup
     * @param  string  $time  "asap", "2026-11-26 18:30", or empty when not chosen yet
     */
    public function __construct(
        public OrderType $type,
        public ?int $locationId,
        public ?int $zoneId,
        public string $time,
    ) {}
}
