<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Domain\ValueObjects;

/**
 * What was chosen on the menu, as ids: the size and the options. Only for ordering the same again;
 * everything that is shown or charged is a copy in the order line.
 */
final readonly class LineChoice
{
    /**
     * @param  array<int, list<int>>  $options  option group id => chosen option ids
     */
    public function __construct(
        public int $variantId,
        public array $options,
    ) {}
}
