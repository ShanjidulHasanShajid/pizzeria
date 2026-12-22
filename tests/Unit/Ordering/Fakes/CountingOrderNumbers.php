<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Application\Ports\OrderNumberGenerator;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;

/**
 * PZ-222222, PZ-222223, PZ-222224 ...
 */
final class CountingOrderNumbers implements OrderNumberGenerator
{
    private int $next = 222_222;

    public function next(): OrderNumber
    {
        return OrderNumber::fromString((string) $this->next++);
    }
}
