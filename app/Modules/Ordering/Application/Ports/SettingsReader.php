<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Application\DTOs\CheckoutSettings;
use App\Modules\Ordering\Application\DTOs\ShopDetails;

/**
 * The settings the checkout and the invoice need (Content owns them).
 */
interface SettingsReader
{
    public function checkout(): CheckoutSettings;

    public function shop(): ShopDetails;
}
