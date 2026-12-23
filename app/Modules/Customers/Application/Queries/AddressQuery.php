<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Queries;

use App\Modules\Customers\Application\DTOs\AddressView;

interface AddressQuery
{
    /**
     * The default address first, then the newest.
     *
     * @return list<AddressView>
     */
    public function ofCustomer(int $userId): array;

    /** Null also for an address of another customer. */
    public function find(int $userId, int $id): ?AddressView;
}
