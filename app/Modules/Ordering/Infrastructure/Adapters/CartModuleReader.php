<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\PricedCartLine;
use App\Modules\Cart\Application\DTOs\PricedCartOption;
use App\Modules\Cart\Application\DTOs\PricedComboItem;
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
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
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
        $productIds = [];

        foreach ($lines as $line) {
            array_push($productIds, $line->productId, ...array_map(fn (PricedComboItem $item): int => $item->productId, $line->comboItems));
        }

        $preparations = $this->preparations->byIds(array_values(array_unique($productIds)));

        return new CheckoutCart(array_map(
            fn (PricedCartLine $line): CheckoutCartLine => $line->comboItems === []
                ? $this->toLine($line, $preparations[$line->productId] ?? null)
                : $this->toComboLine($line, $preparations),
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
            $this->toOptions($line->options),
            $line->note,
            $line->quantity,
            $line->unitPrice,
            $preparation === null ? 0 : $preparation->leadMinutes,
            $line->problem,
            new LineChoice($line->variantId, $line->choices),
        );
    }

    /**
     * The kitchen makes the items, so stations and minutes come from them. The slowest one decides.
     *
     * @param  array<int, ProductPreparation>  $preparations  product id => preparation
     */
    private function toComboLine(PricedCartLine $line, array $preparations): CheckoutCartLine
    {
        $items = [];
        $leadMinutes = 0;

        foreach ($line->comboItems as $item) {
            $preparation = $preparations[$item->productId] ?? null;
            $leadMinutes = max($leadMinutes, $preparation === null ? 0 : $preparation->leadMinutes);
            $items[] = new OrderComboItem(
                $item->slotId,
                $item->slotName,
                $item->choiceId,
                $item->productName,
                $item->variantLabel,
                $preparation === null ? '' : $preparation->kitchenStation,
                $item->quantity,
                $item->upcharge,
                $this->toOptions($item->options),
                $item->optionIds,
            );
        }

        return new CheckoutCartLine(
            $line->productId,
            $line->productName,
            null,
            null,
            [],
            $line->note,
            $line->quantity,
            $line->unitPrice,
            $leadMinutes,
            $line->problem,
            null,
            $items,
            ($preparations[$line->productId] ?? null)?->isGiftBox === true,
        );
    }

    /**
     * @param  list<PricedCartOption>  $options
     * @return list<OrderLineOption>
     */
    private function toOptions(array $options): array
    {
        return array_map(fn (PricedCartOption $option): OrderLineOption => new OrderLineOption($option->groupTitle, $option->name, $option->charged), $options);
    }
}
