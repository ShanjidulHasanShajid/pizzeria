<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

final class CartCanBeOrdered implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        if ($facts->isCartEmpty) {
            return CheckoutProblem::blocking('cart', 'Your cart is empty.');
        }

        return $facts->hasUnavailableLines
            ? CheckoutProblem::blocking('cart', 'Some items in your cart cannot be ordered any more. Change or remove them in the cart.')
            : null;
    }
}
