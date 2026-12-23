<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item that can be picked for a slot, always in one size.
 */
final readonly class ComboChoiceView
{
    /**
     * @param  ?int  $sizeTierId  options can have another price per size
     * @param  ?string  $imagePath  thumbnail, relative to the public disk
     * @param  Money  $upcharge  on top of the bundle price
     */
    public function __construct(
        public int $id,
        public int $productId,
        public string $productName,
        public string $variantLabel,
        public ?int $sizeTierId,
        public ?string $imagePath,
        public Money $upcharge,
        public bool $isDefault,
        public bool $isAvailable,
    ) {}
}
