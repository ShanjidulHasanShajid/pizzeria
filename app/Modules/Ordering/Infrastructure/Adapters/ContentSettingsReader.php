<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Content\Application\Queries\SettingsQuery;
use App\Modules\Ordering\Application\DTOs\CheckoutSettings;
use App\Modules\Ordering\Application\DTOs\ShopDetails;
use App\Modules\Ordering\Application\Ports\SettingsReader;
use App\Modules\Ordering\Domain\ValueObjects\VatRule;

final class ContentSettingsReader implements SettingsReader
{
    public function __construct(private readonly SettingsQuery $settings) {}

    public function checkout(): CheckoutSettings
    {
        $settings = $this->settings->current();

        return new CheckoutSettings($settings->isStoreOpen, new VatRule($settings->vatPercentage, $settings->pricesIncludeVat));
    }

    public function shop(): ShopDetails
    {
        $settings = $this->settings->current();

        return new ShopDetails($settings->siteName, $settings->addressLine, $settings->phone, $settings->email);
    }
}
