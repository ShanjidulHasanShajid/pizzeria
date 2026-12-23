<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\DTOs;

/**
 * A saved address for the pages of its customer.
 */
final readonly class AddressView
{
    /**
     * @param  string  $area  may be empty
     * @param  ?int  $zoneId  null when none was chosen, or we do not deliver there any more
     * @param  ?string  $zoneName  null together with the id
     * @param  string  $forOrder  address and area as one text
     */
    public function __construct(
        public int $id,
        public string $label,
        public string $address,
        public string $area,
        public ?int $zoneId,
        public ?string $zoneName,
        public bool $isDefault,
        public string $forOrder,
    ) {}
}
