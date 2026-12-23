<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Services;

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Domain\ValueObjects\AddressDetails;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;

/**
 * Turns the form into checked details, the same way for a new and a changed address.
 */
final class AddressInputReader
{
    public function __construct(private readonly DeliveryZones $zones) {}

    public function read(SaveAddressInput $input): AddressDetails
    {
        $details = AddressDetails::fromInput($input->label, $input->address, $input->area, $input->zoneId);

        if ($input->zoneId !== null && ! isset($this->zones->names()[$input->zoneId])) {
            throw ValidationFailed::forField('delivery_zone_id', 'Choose a delivery zone from the list.');
        }

        return $details;
    }
}
