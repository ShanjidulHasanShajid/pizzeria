<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\UseCases;

use App\Modules\Cart\Domain\Repositories\CartRepository;
use App\Modules\Cart\Domain\ValueObjects\CartOwner;

/**
 * Removes the cart of a customer who deleted the account; its notes can be personal.
 */
final class ForgetCustomerCart
{
    public function __construct(private readonly CartRepository $carts) {}

    public function handle(int $userId): void
    {
        $cart = $this->carts->find(CartOwner::customer($userId));

        if ($cart !== null) {
            $this->carts->delete($cart);
        }
    }
}
