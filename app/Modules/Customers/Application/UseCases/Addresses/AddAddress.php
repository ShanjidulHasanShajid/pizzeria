<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use App\Modules\Customers\Application\Services\AddressInputReader;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Customers\Domain\ValueObjects\Address;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;

/**
 * Adds an address to the address book. The first one is always the default. Returns its id.
 */
final class AddAddress
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly AddressInputReader $reader,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(SaveAddressInput $input): int
    {
        $details = $this->reader->read($input);

        return $this->transactions->run(function () use ($input, $details): int {
            $count = count($this->addresses->ofCustomer($input->userId));

            if ($count >= Address::MAX_PER_CUSTOMER) {
                throw ValidationFailed::forField('label', sprintf('You can save at most %d addresses. Delete one first.', Address::MAX_PER_CUSTOMER));
            }

            $id = $this->addresses->save(Address::create($input->userId, $details));

            if ($count === 0 || $input->makeDefault) {
                $this->addresses->makeDefault($input->userId, $id);
            }

            return $id;
        });
    }
}
