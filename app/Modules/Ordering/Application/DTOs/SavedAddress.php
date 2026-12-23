<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

/**
 * An address the customer has saved before.
 */
final readonly class SavedAddress
{
    /**
     * @param  string  $label  for example "Home"
     * @param  string  $address  ready for the address field of an order
     * @param  ?int  $zoneId  null when it has none we deliver to
     */
    public function __construct(
        public int $id,
        public string $label,
        public string $address,
        public ?int $zoneId,
    ) {}
}
