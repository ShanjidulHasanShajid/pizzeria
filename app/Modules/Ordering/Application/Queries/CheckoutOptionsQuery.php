<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\Queries;

use App\Modules\Ordering\Application\DTOs\CheckoutOptions;

interface CheckoutOptionsQuery
{
    /** The zones and branches a customer can choose right now, in the order of the admin. */
    public function current(): CheckoutOptions;
}
