<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Enums;

/**
 * What kind of thing an order line is. Custom pizzas (Phase 16) get their own case too.
 */
enum OrderLineType: string
{
    case Standard = 'standard';
    case Combo = 'combo';
}
