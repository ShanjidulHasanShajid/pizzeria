<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

use App\Modules\Shared\Domain\ValueObjects\Percentage;

/**
 * How VAT works in this shop (from the settings).
 */
final readonly class VatRule
{
    public function __construct(
        public Percentage $percentage,
        public bool $pricesIncludeVat,
    ) {}
}
