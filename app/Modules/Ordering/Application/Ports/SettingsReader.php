<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Ports;

use App\Modules\Ordering\Application\DTOs\CheckoutSettings;

/**
 * The settings the checkout needs (Content owns them).
 */
interface SettingsReader
{
    public function checkout(): CheckoutSettings;
}
