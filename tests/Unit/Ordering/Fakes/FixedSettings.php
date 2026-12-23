<?php

declare(strict_types=1);

namespace Tests\Unit\Ordering\Fakes;

use App\Modules\Ordering\Application\DTOs\CheckoutSettings;
use App\Modules\Ordering\Application\DTOs\ShopDetails;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Domain\ValueObjects\VatRule;
use App\Modules\Shared\Domain\ValueObjects\Percentage;

final class FixedSettings implements SettingsReader
{
    public bool $isStoreOpen = true;

    public string $vat = '0';

    public bool $pricesIncludeVat = true;

    public function checkout(): CheckoutSettings
    {
        return new CheckoutSettings($this->isStoreOpen, new VatRule(Percentage::fromString($this->vat), $this->pricesIncludeVat));
    }

    public function shop(): ShopDetails
    {
        return new ShopDetails('Pizzeria', 'Road 11, Dhaka', '16247', 'hello@example.com');
    }
}
