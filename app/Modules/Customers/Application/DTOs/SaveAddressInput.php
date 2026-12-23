<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\DTOs;

final readonly class SaveAddressInput
{
    /**
     * @param  ?int  $id  null for a new address
     * @param  int  $userId  the customer who is logged in, never a value from the form
     */
    public function __construct(
        public ?int $id,
        public int $userId,
        public string $label,
        public string $address,
        public string $area,
        public ?int $zoneId,
        public bool $makeDefault,
    ) {}
}
