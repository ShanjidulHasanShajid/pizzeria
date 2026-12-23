<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Adapters;

use App\Modules\Customers\Application\DTOs\AddressView;
use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Queries\AddressQuery;
use App\Modules\Customers\Application\UseCases\Addresses\SaveOrderAddress;
use App\Modules\Customers\Domain\ValueObjects\Address;
use App\Modules\Ordering\Application\DTOs\AddressBook;
use App\Modules\Ordering\Application\DTOs\SavedAddress;
use App\Modules\Ordering\Application\Ports\SavedAddresses;
use App\Modules\Shared\Domain\Exceptions\DomainException;

/**
 * Gives the checkout of Ordering the address book. The port belongs to Ordering.
 */
final class CheckoutAddressBook implements SavedAddresses
{
    public function __construct(
        private readonly AddressQuery $addresses,
        private readonly SaveOrderAddress $saveOrderAddress,
    ) {}

    public function of(int $userId): AddressBook
    {
        $addresses = $this->addresses->ofCustomer($userId);

        return new AddressBook(
            array_map(fn (AddressView $address): SavedAddress => new SavedAddress(
                $address->id,
                $address->label,
                $address->forOrder,
                $address->zoneId,
            ), $addresses),
            count($addresses) < Address::MAX_PER_CUSTOMER,
        );
    }

    public function add(int $userId, string $address, int $zoneId): void
    {
        try {
            $this->saveOrderAddress->handle(new SaveAddressInput(null, $userId, '', $address, '', $zoneId, false));
        } catch (DomainException) {
            // The order is placed. Nobody may see an error because the address book is full.
        }
    }
}
