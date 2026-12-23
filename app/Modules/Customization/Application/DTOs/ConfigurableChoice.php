<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

use App\Modules\Shared\Domain\ValueObjects\Money;

/**
 * One item that can be picked for a slot, always in one size.
 */
final readonly class ConfigurableChoice
{
    /**
     * @param  ?string  $imagePath  thumbnail, relative to the public disk
     * @param  Money  $upcharge  on top of the bundle price
     * @param  list<ProductOptionGroupView>  $groups  only the required ones: a combo has no optional extras
     */
    public function __construct(
        public int $id,
        public string $productName,
        public string $variantLabel,
        public ?int $sizeTierId,
        public ?string $imagePath,
        public Money $upcharge,
        public bool $isDefault,
        public bool $isAvailable,
        public array $groups,
    ) {}

    public function label(): string
    {
        return "{$this->productName}, {$this->variantLabel}";
    }
}
