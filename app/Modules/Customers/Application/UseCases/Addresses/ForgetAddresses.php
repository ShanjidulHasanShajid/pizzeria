<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Domain\Repositories\AddressRepository;

/**
 * Removes every address of a customer who deleted the account. For good, not into a trash:
 * an address is personal data, and nothing else needs it (an order has its own copy).
 */
final class ForgetAddresses
{
    public function __construct(private readonly AddressRepository $addresses) {}

    public function handle(int $userId): void
    {
        $this->addresses->forceDeleteAll($userId);
    }
}
