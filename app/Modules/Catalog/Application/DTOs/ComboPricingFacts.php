<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\DateRange;

/**
 * One combo, reduced to what pricing needs. Other modules use this instead of the Product entity.
 */
final readonly class ComboPricingFacts
{
    /**
     * @param  ProductPricingFacts  $combo  its only variant is the bundle price
     * @param  DateRange  $availability  when it can be ordered
     * @param  list<ComboSlotFacts>  $slots  in display order
     */
    public function __construct(
        public ProductPricingFacts $combo,
        public DateRange $availability,
        public array $slots,
    ) {}
}
