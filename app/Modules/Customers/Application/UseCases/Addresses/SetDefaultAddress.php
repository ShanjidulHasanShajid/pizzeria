<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\UseCases\Addresses;

use App\Modules\Customers\Application\DTOs\AddressIdInput;
use App\Modules\Customers\Domain\Repositories\AddressRepository;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

final class SetDefaultAddress
{
    public function __construct(
        private readonly AddressRepository $addresses,
        private readonly TransactionManager $transactions,
    ) {}

    public function handle(AddressIdInput $input): void
    {
        if ($this->addresses->find($input->userId, $input->id) === null) {
            throw EntityNotFound::withId('Address', $input->id);
        }

        $this->transactions->run(fn () => $this->addresses->makeDefault($input->userId, $input->id));
    }
}
