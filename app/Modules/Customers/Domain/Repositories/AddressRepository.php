<?php

declare(strict_types=1);

namespace App\Modules\Customers\Domain\Repositories;

use App\Modules\Customers\Domain\ValueObjects\Address;

/**
 * The saved addresses. Every method asks for the customer too: an address of somebody else
 * is simply not found, so nobody can forget to check whose it is.
 */
interface AddressRepository
{
    /**
     * The default address first, then the newest.
     *
     * @return list<Address>
     */
    public function ofCustomer(int $userId): array;

    public function find(int $userId, int $id): ?Address;

    /** Inserts when it has no id yet, otherwise updates. Does not touch the default. Returns the id. */
    public function save(Address $address): int;

    /** Makes this one the default, and only this one. */
    public function makeDefault(int $userId, int $id): void;

    /** Soft delete. */
    public function delete(int $userId, int $id): void;

    /** Removes all addresses for good, also the deleted ones. For a customer who deletes the account. */
    public function forceDeleteAll(int $userId): void;
}
