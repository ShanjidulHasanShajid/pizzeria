<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Application\DTOs\AddressIdInput;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * Deletes an address. When it was the default, the newest of the others becomes it.
 */
final class DeleteAddress
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(AddressIdInput $input): void
    {
        $address = $this->addresses->find($input->userId, $input->id) ?? throw EntityNotFound::withId('Address', $input->id);

        $this->transactions->run(function () use ($input, $address): void {
            $this->addresses->delete($input->userId, $input->id);
            $next = $this->addresses->ofCustomer($input->userId)[0] ?? null;

            if ($address->isDefault && $next !== null) {
                $this->addresses->makeDefault($input->userId, (int) $next->id);
            }
        });
    }
}
