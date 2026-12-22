<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Exceptions;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Shared\Domain\Exceptions\DomainException;

final class InvalidStatusChange extends DomainException
{
    public static function notAllowed(OrderStatus $from, OrderStatus $to, OrderType $type): self
    {
        return new self(sprintf('An order that is "%s" cannot become "%s".', $from->label($type), $to->label($type)));
    }

    public static function cancelNeedsReason(): self
    {
        return new self('Cancel an order with a reason.');
    }
}
