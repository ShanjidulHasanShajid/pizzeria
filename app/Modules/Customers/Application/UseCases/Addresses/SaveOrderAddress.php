<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Ports\DeliveryZones;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\AddressDetails;

/**
 * Puts the address of an order into the address book, unless it is there already. It is named after
 * the delivery zone; the customer can rename it later.
 */
final class SaveOrderAddress
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly DeliveryZones $zones,
        private readonly AddAddress $addAddress,
    ) {}

    /**
     * @param  SaveAddressInput  $input  its label is not used
     */
    public function handle(SaveAddressInput $input): void
    {
        $label = mb_substr($this->zones->names()[$input->zoneId ?? 0] ?? 'Address', 0, AddressDetails::LABEL_MAX_LENGTH);
        $wanted = AddressDetails::fromInput($label, $input->address, $input->area, $input->zoneId);

        foreach ($this->addresses->ofCustomer($input->userId) as $known) {
            if ($known->details->forOrder() === $wanted->forOrder()) {
                return;
            }
        }

        $this->addAddress->handle(new SaveAddressInput(
            null, $input->userId, $label, $input->address, $input->area, $input->zoneId, $input->makeDefault,
        ));
    }
}
