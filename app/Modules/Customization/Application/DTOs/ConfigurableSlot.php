<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\DTOs;

/**
 * One slot of a combo to fill.
 */
final readonly class ConfigurableSlot
{
    /**
     * @param  int  $quantity  how many picks it needs
     * @param  list<ConfigurableChoice>  $choices  in display order; sold-out ones included and marked
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $quantity,
        public array $choices,
    ) {}

    public function choice(?int $id): ?ConfigurableChoice
    {
        return array_find($this->choices, fn (ConfigurableChoice $choice): bool => $choice->id === $id);
    }

    /** What is picked when the page opens: the default, or when that is sold out the first one that can be ordered. */
    public function startChoice(): ?ConfigurableChoice
    {
        return array_find($this->choices, fn (ConfigurableChoice $choice): bool => $choice->isDefault && $choice->isAvailable)
            ?? array_find($this->choices, fn (ConfigurableChoice $choice): bool => $choice->isAvailable);
    }
}
