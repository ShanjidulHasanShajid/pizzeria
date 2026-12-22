<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Policies;

use App\Modules\Ordering\Domain\ValueObjects\CheckoutFacts;
use App\Modules\Ordering\Domain\ValueObjects\CheckoutProblem;

/**
 * Lead time and opening hours: the chosen time must be one of the available ones.
 */
final class TimeIsPossible implements CheckoutPolicy
{
    public function check(CheckoutFacts $facts): ?CheckoutProblem
    {
        // Without a usable branch another rule speaks first; without items there is nothing to time.
        if ($facts->times === null || $facts->branch === null || ! $facts->branch->isActive || $facts->isCartEmpty) {
            return null;
        }

        if ($facts->times->isEmpty()) {
            return CheckoutProblem::blocking('time', 'This branch cannot make your order in the next days.');
        }

        if ($facts->time === null) {
            return CheckoutProblem::missing('time', 'Choose a time.');
        }

        if ($facts->times->allows($facts->time)) {
            return null;
        }

        return CheckoutProblem::blocking('time', $facts->time->isAsap()
            ? 'We cannot make your order right now. Choose a later time.'
            : 'This time is not possible any more. Choose another one.');
    }
}
