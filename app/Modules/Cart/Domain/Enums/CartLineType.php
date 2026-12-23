<?php

declare(strict_types=1);

namespace App\Modules\Cart\Domain\Enums;

/**
 * What kind of thing a cart line holds. A combo remembers other choices than a normal product.
 * Custom pizzas (Phase 16) get their own case too.
 */
enum CartLineType: string
{
    case Standard = 'standard';
    case Combo = 'combo';
}
