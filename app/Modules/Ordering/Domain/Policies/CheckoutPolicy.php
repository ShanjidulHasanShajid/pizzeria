<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

/**
 * One rule of the checkout.
 */
interface CheckoutPolicy
{
    /** Null when the rule is kept. */
    public function check(CheckoutFacts $facts): ?CheckoutProblem;
}
