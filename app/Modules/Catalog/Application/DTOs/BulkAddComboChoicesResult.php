<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\DTOs;

final readonly class BulkAddComboChoicesResult
{
    /**
     * @param  int  $alreadyOffered  items the slot had already; they kept their own upcharge
     */
    public function __construct(
        public int $added,
        public int $alreadyOffered,
    ) {}
}
