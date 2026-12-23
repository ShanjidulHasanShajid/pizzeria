<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Exceptions\InvalidCombo;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\SortOrder;

/**
 * One thing a customer can pick in a slot: a product in one fixed size, for example
 * "Pepperoni, Large", with an upcharge when it costs more than the others.
 * Part of the Product aggregate: change it only through the combo.
 */
final class ComboChoice
{
    private function __construct(
        private ?int $id,
        private int $productId,
        private int $variantId,
        private Money $upcharge,
        private bool $isDefault,
        private SortOrder $sort,
    ) {}

    /**
     * A new choice. It takes the whole product and not only its id, so it can check the rule
     * "a choice is a normal menu item in one of its own sizes".
     */
    public static function of(Product $product, int $variantId, Money $upcharge): self
    {
        $productId = $product->id();

        if ($productId === null || $product->type() !== ProductType::Standard) {
            throw InvalidCombo::onlyStandardProducts($product->name());
        }

        foreach ($product->variants() as $variant) {
            if ($variant->id() === $variantId) {
                return new self(null, $productId, $variantId, $upcharge, false, SortOrder::first());
            }
        }

        throw InvalidCombo::unknownVariant($product->name());
    }

    public static function reconstitute(int $id, int $productId, int $variantId, Money $upcharge, bool $isDefault, SortOrder $sort): self
    {
        return new self($id, $productId, $variantId, $upcharge, $isDefault, $sort);
    }

    /** The same choice without an id, for a copy of the combo. */
    public function copy(): self
    {
        return new self(null, $this->productId, $this->variantId, $this->upcharge, $this->isDefault, $this->sort);
    }

    public function changeUpcharge(Money $upcharge): void
    {
        $this->upcharge = $upcharge;
    }

    public function moveTo(SortOrder $sort): void
    {
        $this->sort = $sort;
    }

    /** Only ComboSlot calls this, right after clearing the old default. */
    public function markAsDefault(): void
    {
        $this->isDefault = true;
    }

    /** Only ComboSlot calls this. */
    public function unmarkAsDefault(): void
    {
        $this->isDefault = false;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function variantId(): int
    {
        return $this->variantId;
    }

    public function upcharge(): Money
    {
        return $this->upcharge;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function sort(): SortOrder
    {
        return $this->sort;
    }
}
