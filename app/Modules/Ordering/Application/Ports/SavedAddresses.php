<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Application\DTOs\AddressBook;

/**
 * The address book of a customer. The Customers module owns it and implements this port, so Ordering
 * does not know that module.
 */
interface SavedAddresses
{
    public function of(int $userId): AddressBook;

    /**
     * Saves the address of an order for the next time. When that is not possible (the book is full,
     * or the address is in it already), nothing happens: the order is what counts.
     */
    public function add(int $userId, string $address, int $zoneId): void;
}
