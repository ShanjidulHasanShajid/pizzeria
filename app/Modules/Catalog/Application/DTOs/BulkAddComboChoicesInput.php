<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

final readonly class BulkAddComboChoicesInput
{
    /**
     * @param  string  $size  a variant label, for example "Large" or "1.5 L"; compared without case
     * @param  Money  $upcharge  the same for every added choice
     */
    public function __construct(
        public int $comboId,
        public int $slotId,
        public int $categoryId,
        public string $size,
        public Money $upcharge,
    ) {}
}
