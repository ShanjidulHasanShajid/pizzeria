<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * Everything a customer can choose in one combo.
 */
final readonly class ComboConfiguration
{
    /**
     * @param  Money  $bundlePrice  before upcharges and options
     * @param  list<ConfigurableSlot>  $slots  in display order
     */
    public function __construct(
        public int $comboId,
        public Money $bundlePrice,
        public array $slots,
    ) {}
}
