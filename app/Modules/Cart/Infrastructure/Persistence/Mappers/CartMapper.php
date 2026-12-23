<?php

declare(strict_types=1);

namespace App\Modules\Cart\Infrastructure\Persistence\Mappers;

use App\Modules\Cart\Domain\Entities\Cart;
use App\Modules\Cart\Domain\Entities\CartLine;
use App\Modules\Cart\Domain\Enums\CartLineType;
use App\Modules\Cart\Domain\ValueObjects\CartOwner;
use App\Modules\Cart\Domain\ValueObjects\ChosenOptions;
use App\Modules\Cart\Domain\ValueObjects\ComboPick;
use App\Modules\Cart\Domain\ValueObjects\ComboPicks;
use App\Modules\Cart\Domain\ValueObjects\KitchenNote;
use App\Modules\Cart\Infrastructure\Persistence\Models\Cart as CartModel;
use App\Modules\Cart\Infrastructure\Persistence\Models\CartLine as CartLineModel;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Translates between the carts and cart_lines rows and the Cart aggregate.
 */
final class CartMapper
{
    /**
     * The model must come with lines loaded.
     */
    public function toEntity(CartModel $model): Cart
    {
        return Cart::reconstitute(
            $model->id,
            $model->user_id === null ? CartOwner::guest((string) $model->guest_token) : CartOwner::customer($model->user_id),
            array_values($model->lines->map(fn (CartLineModel $line): CartLine => $this->toLine($line))->all()),
        );
    }

    /**
     * The column that finds the cart of this owner.
     *
     * @return array<string, int|string|null>
     */
    public function ownerColumns(CartOwner $owner): array
    {
        return $owner->isGuest() ? ['guest_token' => $owner->guestToken()] : ['user_id' => $owner->userId()];
    }

    /**
     * The cart_lines columns for fill().
     *
     * @return array<string, mixed>
     */
    public function lineAttributes(CartLine $line): array
    {
        return [
            'type' => $line->type(),
            'product_id' => $line->productId(),
            'variant_id' => $line->variantId(),
            'selections' => $line->type() === CartLineType::Combo ? $this->picksToJson($line->picks()) : $line->options()->toArray(),
            'note' => $line->note()->text(),
            'quantity' => $line->quantity()->value(),
            'last_unit_price' => $line->lastUnitPrice()->poisha(),
        ];
    }

    /**
     * @return list<array{slot: int, choice: int, options: array<int, list<int>>}>
     */
    private function picksToJson(ComboPicks $picks): array
    {
        return array_map(fn (ComboPick $pick): array => [
            'slot' => $pick->slotId(),
            'choice' => $pick->choiceId(),
            'options' => $pick->options()->toArray(),
        ], $picks->all());
    }

    /**
     * @param  array<int, array{slot: int, choice: int, options: array<int, list<int>>}>  $picks
     */
    private function picksFromJson(array $picks): ComboPicks
    {
        return ComboPicks::of(...array_map(
            fn (array $pick): ComboPick => ComboPick::of($pick['slot'], $pick['choice'], ChosenOptions::of($pick['options'])),
            array_values($picks),
        ));
    }

    private function toLine(CartLineModel $model): CartLine
    {
        $isCombo = $model->type === CartLineType::Combo;

        return CartLine::reconstitute(
            $model->id,
            $model->type,
            $model->product_id,
            $model->variant_id,
            $isCombo ? ChosenOptions::none() : ChosenOptions::of($model->selections),
            KitchenNote::of($model->note),
            Quantity::of($model->quantity),
            Money::fromPoisha($model->last_unit_price),
            $isCombo ? $this->picksFromJson($model->selections) : null,
        );
    }
}
