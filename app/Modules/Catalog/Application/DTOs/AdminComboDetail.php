<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * What the Combo section of the product page shows.
 */
final readonly class AdminComboDetail
{
    /**
     * @param  Money  $savings  what "You save" shows in the shop; zero when nothing is saved
     * @param  list<AdminComboSlotRow>  $slots  in display order
     */
    public function __construct(
        public int $id,
        public bool $isPublished,
        public Money $bundlePrice,
        public Money $savings,
        public array $slots,
    ) {}
}
