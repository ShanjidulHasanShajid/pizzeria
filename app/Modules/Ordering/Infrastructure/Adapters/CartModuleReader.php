<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\PricedCartLine;
use App\Modules\Cart\Application\DTOs\PricedCartOption;
use App\Modules\Cart\Application\Queries\CartCountQuery;
use App\Modules\Cart\Application\UseCases\ClearCart;
use App\Modules\Cart\Application\UseCases\GetPricedCart;
use App\Modules\Cart\Application\UseCases\LockCart;
use App\Modules\Catalog\Application\DTOs\ProductPreparation;
use App\Modules\Catalog\Application\Queries\ProductPreparationQuery;
use App\Modules\Ordering\Application\DTOs\CheckoutCart;
use App\Modules\Ordering\Application\DTOs\CheckoutCartLine;
use App\Modules\Ordering\Application\Ports\CartReader;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;

/**
 * The cart with its prices from the Cart module; kitchen station and lead time from the Catalog module.
 */
final class CartModuleReader implements CartReader
{
    public function __construct(
        private readonly CartCountQuery $count,
        private readonly LockCart $lockCart,
        private readonly GetPricedCart $getCart,
        private readonly ClearCart $clearCart,
        private readonly ProductPreparationQuery $preparations,
    ) {}

    public function isEmpty(): bool
    {
        return $this->count->forCurrentVisitor() === 0;
    }

    public function lock(): void
    {
        $this->lockCart->handle();
    }

    public function read(): CheckoutCart
    {
        $lines = $this->getCart->handle()->lines;
        $preparations = $this->preparations->byIds(array_values(array_unique(
            array_map(fn (PricedCartLine $line): int => $line->productId, $lines),
        )));

        return new CheckoutCart(array_map(
            fn (PricedCartLine $line): CheckoutCartLine => $this->toLine($line, $preparations[$line->productId] ?? null),
            $lines,
        ));
    }

    public function clear(): void
    {
        $this->clearCart->handle();
    }

    private function toLine(PricedCartLine $line, ?ProductPreparation $preparation): CheckoutCartLine
    {
        return new CheckoutCartLine(
            $line->productId,
            $line->productName,
            $line->variantLabel,
            $preparation?->kitchenStation,
            array_map(
                fn (PricedCartOption $option): OrderLineOption => new OrderLineOption($option->groupTitle, $option->name, $option->charged),
                $line->options,
            ),
            $line->note,
            $line->quantity,
            $line->unitPrice,
            $preparation === null ? 0 : $preparation->leadMinutes,
            $line->problem,
            new LineChoice($line->variantId, $line->choices),
        );
    }
}
