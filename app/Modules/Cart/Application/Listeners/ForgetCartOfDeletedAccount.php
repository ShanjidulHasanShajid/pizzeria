<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\Listeners;

use App\Modules\Cart\Application\UseCases\ForgetCustomerCart;
use App\Modules\Identity\Application\Events\AccountDeleted;

final class ForgetCartOfDeletedAccount
{
    public function __construct(private readonly ForgetCustomerCart $forgetCart) {}

    public function handle(AccountDeleted $event): void
    {
        $this->forgetCart->handle($event->userId);
    }
}
