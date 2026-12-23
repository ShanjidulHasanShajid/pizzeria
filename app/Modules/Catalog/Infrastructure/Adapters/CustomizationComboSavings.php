<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Adapters;

use App\Modules\Catalog\Application\Ports\ComboSavings;
use App\Modules\Customization\Application\UseCases\CalculateComboSavings;

final class CustomizationComboSavings implements ComboSavings
{
    public function __construct(private readonly CalculateComboSavings $calculate) {}

    public function of(array $comboIds): array
    {
        return $this->calculate->handle($comboIds);
    }
}
