<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Ordering\Application\Ports\CartWriter;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Shared\Domain\Exceptions\DomainException;

/**
 * The same way into the cart as the button "Add to cart", so the same checks and prices.
 */
final class CartModuleWriter implements CartWriter
{
    public function __construct(private readonly AddStandardItem $addItem) {}

    public function add(int $productId, LineChoice $choice, ?string $note, int $quantity): ?string
    {
        try {
            $this->addItem->handle(new AddStandardItemInput($productId, $choice->variantId, $choice->options, $note, $quantity));
        } catch (DomainException $refused) {
            return $refused->getMessage();
        }

        return null;
    }
}
