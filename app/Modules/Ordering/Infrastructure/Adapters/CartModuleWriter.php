<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\AddComboToCartInput;
use App\Modules\Cart\Application\DTOs\AddStandardItemInput;
use App\Modules\Cart\Application\DTOs\ComboPickInput;
use App\Modules\Cart\Application\UseCases\AddComboToCart;
use App\Modules\Cart\Application\UseCases\AddStandardItem;
use App\Modules\Ordering\Application\Ports\CartWriter;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Shared\Domain\Exceptions\DomainException;
use Closure;

/**
 * The same way into the cart as the button "Add to cart", so the same checks and prices.
 */
final class CartModuleWriter implements CartWriter
{
    public function __construct(
        private readonly AddStandardItem $addItem,
        private readonly AddComboToCart $addCombo,
    ) {}

    public function add(int $productId, LineChoice $choice, ?string $note, int $quantity): ?string
    {
        return $this->problemOf(fn () => $this->addItem->handle(
            new AddStandardItemInput($productId, $choice->variantId, $choice->options, $note, $quantity),
        ));
    }

    public function addCombo(int $comboId, array $items, ?string $note, int $quantity): ?string
    {
        $picks = [];

        foreach ($items as $item) {
            // The cart knows single picks: "2 × Margherita" was picked twice.
            array_push($picks, ...array_fill(0, $item->quantity, new ComboPickInput($item->slotId, $item->choiceId, $item->optionIds)));
        }

        return $this->problemOf(fn () => $this->addCombo->handle(new AddComboToCartInput($comboId, $picks, $note, $quantity)));
    }

    /**
     * @param  Closure(): void  $add
     */
    private function problemOf(Closure $add): ?string
    {
        try {
            $add();
        } catch (DomainException $refused) {
            return $refused->getMessage();
        }

        return null;
    }
}
