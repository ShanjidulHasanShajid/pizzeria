<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Enums;

/**
 * What kind of thing an order line is. Combos (Phase 15) and custom pizzas (Phase 16) get their own case.
 */
enum OrderLineType: string
{
    case Standard = 'standard';
}
