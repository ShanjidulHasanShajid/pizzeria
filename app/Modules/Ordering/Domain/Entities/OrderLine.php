<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\Entities;

use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\ValueObjects\LineChoice;
use App\Modules\Ordering\Domain\ValueObjects\OrderComboItem;
use App\Modules\Ordering\Domain\ValueObjects\OrderLineOption;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * One line of an order. Everything is a copy from the moment of ordering (a snapshot), so a later
 * change of the menu does not change it. It has no methods that change anything.
 * A combo has its items instead of a size, a kitchen station and options.
 */
final class OrderLine
{
    /**
     * @param  ?int  $productId  only for reports and for ordering again; null when the product was deleted for good
     * @param  list<OrderLineOption>  $options
     * @param  ?LineChoice  $choice  only for ordering again; null for a combo, in old orders and when the size was deleted for good
     * @param  list<OrderComboItem>  $comboItems
     */
    private function __construct(
        private readonly ?int $id,
        private readonly OrderLineType $type,
        private readonly ?int $productId,
        private readonly string $productName,
        private readonly string $variantLabel,
        private readonly string $kitchenStation,
        private readonly array $options,
        private readonly ?string $note,
        private readonly Money $unitPrice,
        private readonly Quantity $quantity,
        private readonly ?LineChoice $choice,
        private readonly array $comboItems = [],
    ) {}

    /**
     * A new line for a normal product. It gets its id when the order is saved.
     *
     * @param  list<OrderLineOption>  $options
     */
    public static function standard(
        int $productId,
        string $productName,
        string $variantLabel,
        string $kitchenStation,
        array $options,
        ?string $note,
        Money $unitPrice,
        Quantity $quantity,
        ?LineChoice $choice = null,
    ): self {
        return new self(null, OrderLineType::Standard, $productId, $productName, $variantLabel, $kitchenStation, $options, $note, $unitPrice, $quantity, $choice);
    }

    /**
     * A new line for a combo with what was picked in it.
     *
     * @param  list<OrderComboItem>  $items
     */
    public static function combo(int $comboId, string $comboName, array $items, ?string $note, Money $unitPrice, Quantity $quantity): self
    {
        return new self(null, OrderLineType::Combo, $comboId, $comboName, '', '', [], $note, $unitPrice, $quantity, null, $items);
    }

    /**
     * Rebuilds a saved line. Only the mapper and tests call this.
     *
     * @param  list<OrderLineOption>  $options
     * @param  list<OrderComboItem>  $comboItems
     */
    public static function reconstitute(
        int $id,
        OrderLineType $type,
        ?int $productId,
        string $productName,
        string $variantLabel,
        string $kitchenStation,
        array $options,
        ?string $note,
        Money $unitPrice,
        Quantity $quantity,
        ?LineChoice $choice = null,
        array $comboItems = [],
    ): self {
        return new self($id, $type, $productId, $productName, $variantLabel, $kitchenStation, $options, $note, $unitPrice, $quantity, $choice, $comboItems);
    }

    public function lineTotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function type(): OrderLineType
    {
        return $this->type;
    }

    public function productId(): ?int
    {
        return $this->productId;
    }

    public function choice(): ?LineChoice
    {
        return $this->choice;
    }

    /**
     * @return list<OrderComboItem> empty for a normal product
     */
    public function comboItems(): array
    {
        return $this->comboItems;
    }

    public function productName(): string
    {
        return $this->productName;
    }

    /** Empty for a combo. */
    public function variantLabel(): string
    {
        return $this->variantLabel;
    }

    /** Empty for a combo: its items have their own. */
    public function kitchenStation(): string
    {
        return $this->kitchenStation;
    }

    /**
     * @return list<OrderLineOption>
     */
    public function options(): array
    {
        return $this->options;
    }

    public function note(): ?string
    {
        return $this->note;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }
}
