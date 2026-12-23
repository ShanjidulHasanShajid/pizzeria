<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation\Http\Controllers\Storefront;

use App\Modules\Catalog\Application\Queries\StorefrontCatalogQuery;
use Illuminate\Contracts\View\View;

/**
 * The two pages with combos: all meal deals, and those that can be sent as a gift.
 */
final class ComboController
{
    public function __construct(private readonly StorefrontCatalogQuery $catalog) {}

    public function mealDeals(): View
    {
        return view('catalog::storefront.combos', [
            'title' => 'Meal deals',
            'intro' => 'Pick your favourites together and pay less than one by one.',
            'combos' => $this->catalog->combos(),
        ]);
    }

    public function giftBoxes(): View
    {
        return view('catalog::storefront.combos', [
            'title' => 'Gift boxes',
            'intro' => 'Send something delicious. At the checkout you tell us who it is for and what the card should say.',
            'combos' => $this->catalog->giftBoxes(),
        ]);
    }
}
