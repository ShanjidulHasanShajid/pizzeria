<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Controllers\Storefront;

use App\Modules\Ordering\Application\Ports\CartReader;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class CheckoutController
{
    /** The page holds the Livewire component ordering.checkout-page. */
    public function show(CartReader $cart): View|RedirectResponse
    {
        return $cart->isEmpty() ? redirect()->route('cart.show') : view('ordering::storefront.checkout');
    }
}
