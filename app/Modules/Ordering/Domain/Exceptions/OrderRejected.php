<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Exceptions;

use App\Modules\Shared\Domain\Exceptions\DomainException;

/**
 * An order that makes no sense. The checkout rules stop customers long before; this catches mistakes in our code.
 */
final class OrderRejected extends DomainException
{
    public static function withoutLines(): self
    {
        return new self('An order needs at least one item.');
    }

    public static function wrongSubtotal(): self
    {
        return new self('The subtotal of an order must be the sum of its lines.');
    }
}
