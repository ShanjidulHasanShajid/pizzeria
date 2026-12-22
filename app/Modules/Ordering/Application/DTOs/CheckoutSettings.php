<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\DTOs;

use App\Modules\Ordering\Domain\ValueObjects\VatRule;

final readonly class CheckoutSettings
{
    public function __construct(
        public bool $isStoreOpen,
        public VatRule $vatRule,
    ) {}
}
