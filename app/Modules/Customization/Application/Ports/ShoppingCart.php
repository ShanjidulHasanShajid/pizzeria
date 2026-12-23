<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\Ports;

use App\Modules\Customization\Application\DTOs\AddComboInput;
use App\Modules\Customization\Application\DTOs\AddToCartInput;
use App\Modules\Shared\Domain\Exceptions\DomainException;

/**
 * Where a configured item or combo goes. An adapter in Infrastructure hands it to the Cart module.
 */
interface ShoppingCart
{
    /**
     * @throws DomainException when the item is refused; the message is for the customer
     */
    public function add(AddToCartInput $input): void;

    /**
     * @throws DomainException when the combo is refused; the message is for the customer
     */
    public function addCombo(AddComboInput $input): void;
}
