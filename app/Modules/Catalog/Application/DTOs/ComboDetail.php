<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * What a customer can pick in a combo. Texts and photos of the combo itself are in ProductDetail.
 */
final readonly class ComboDetail
{
    /**
     * @param  Money  $bundlePrice  before upcharges and required options
     * @param  list<ComboSlotView>  $slots  in display order
     */
    public function __construct(
        public int $comboId,
        public Money $bundlePrice,
        public array $slots,
    ) {}
}
