<?php

declare(strict_types=1);

namespace App\Modules\Customization\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\AddComboToCartInput;
use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\DTOs\ComboPickInput as CartComboPickInput;
use App\Modules\Cart\Application\UseCases\AddComboToCart;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Customization\Application\DTOs\AddComboInput;
use App\Modules\Customization\Application\DTOs\AddToCartInput;
use App\Modules\Customization\Application\DTOs\ComboPickInput;
use App\Modules\Customization\Application\Ports\ShoppingCart;

/**
 * Puts the item into the cart, through the Application layer of the Cart module.
 */
final class CartShoppingCart implements ShoppingCart
{
    public function __construct(
        private readonly AddStandardItem $addItem,
        private readonly AddComboToCart $addCombo,
    ) {}

    public function add(AddToCartInput $input): void
    {
        $this->addItem->handle(new AddStandardItemInput(
            $input->productId,
            $input->variantId,
            $input->choices,
            $input->note,
            $input->quantity,
        ));
    }

    public function addCombo(AddComboInput $input): void
    {
        $this->addCombo->handle(new AddComboToCartInput(
            $input->comboId,
            array_map(fn (ComboPickInput $pick): CartComboPickInput => new CartComboPickInput($pick->slotId, $pick->choiceId, $pick->options), $input->picks),
            $input->note,
            $input->quantity,
        ));
    }
}
