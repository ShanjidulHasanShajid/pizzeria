<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Services\AddressInputReader;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * Changes an address. The default stays the default until another address becomes it.
 */
final class UpdateAddress
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly AddressInputReader $reader,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(SaveAddressInput $input): void
    {
        $id = (int) $input->id;
        $address = $this->addresses->find($input->userId, $id) ?? throw EntityNotFound::withId('Address', $id);
        $details = $this->reader->read($input);

        $this->transactions->run(function () use ($input, $id, $address, $details): void {
            $this->addresses->save($address->change($details));

            if ($input->makeDefault) {
                $this->addresses->makeDefault($input->userId, $id);
            }
        });
    }
}
