<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\UseCases;

use App\Modules\Cart\Application\Ports\CartContext;
use App\Modules\Cart\Domain\Repositories\CartRepository;

/**
 * For the checkout: nobody else changes the cart of this visitor until the transaction that is
 * running is over. Outside a transaction it does nothing useful. Without a cart there is nothing to lock.
 */
final class LockCart
{
    public function __construct(
        private readonly CartContext $context,
        private readonly CartRepository $carts,
    ) {}

    public function handle(): void
    {
        $owner = $this->context->current();

        if ($owner !== null) {
            $this->carts->lock($owner);
        }
    }
}
