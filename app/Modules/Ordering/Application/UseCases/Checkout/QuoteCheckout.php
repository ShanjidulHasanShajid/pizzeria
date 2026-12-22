<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Checkout;

use App\Modules\Ordering\Application\DTOs\CheckoutChoices;
use App\Modules\Ordering\Application\DTOs\CheckoutQuote;
use App\Modules\Ordering\Application\Services\CheckoutReader;

/**
 * The live preview of the checkout: totals, times and problems. It changes nothing.
 */
final class QuoteCheckout
{
    public function __construct(private readonly CheckoutReader $reader) {}

    public function handle(CheckoutChoices $choices): CheckoutQuote
    {
        return $this->reader->read($choices);
    }
}
