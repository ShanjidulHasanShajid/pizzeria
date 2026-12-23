<?php

declare(strict_types=1);

namespace App\Modules\Customers\Application\Listeners;

use App\Modules\Customers\Application\UseCases\Addresses\ForgetAddresses;
use App\Modules\Identity\Application\Events\AccountDeleted;

final class ForgetAddressesOfDeletedAccount
{
    public function __construct(private readonly ForgetAddresses $forgetAddresses) {}

    public function handle(AccountDeleted $event): void
    {
        $this->forgetAddresses->handle($event->userId);
    }
}
