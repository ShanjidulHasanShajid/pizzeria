<?php

declare(strict_types=1);

namespace App\Modules\Cart\Domain\ValueObjects;

/**
 * Everything that was picked in one combo. The same item may be in here twice. The picks are sorted,
 * so the order of the clicks never makes two equal combos look different.
 */
final readonly class ComboPicks
{
    /**
     * @param  list<ComboPick>  $picks
     */
    private function __construct(private array $picks) {}

    public static function none(): self
    {
        return new self([]);
    }

    public static function of(ComboPick ...$picks): self
    {
        usort($picks, fn (ComboPick $a, ComboPick $b): int => self::sortKey($a) <=> self::sortKey($b));

        return new self($picks);
    }

    /**
     * @return list<ComboPick>
     */
    public function all(): array
    {
        return $this->picks;
    }

    public function equals(self $other): bool
    {
        // == compares by value; === would ask whether they are the same objects.
        return $this->picks == $other->picks;
    }

    /**
     * @return array{int, int, string}
     */
    private static function sortKey(ComboPick $pick): array
    {
        return [$pick->slotId(), $pick->choiceId(), (string) json_encode($pick->options()->toArray())];
    }
}
