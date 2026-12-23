<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Queries;

use App\Modules\Catalog\Application\DTOs\AdminComboDetail;
use App\Modules\Catalog\Application\DTOs\ComboItemOption;

/**
 * Read side of the Combo section on the admin product page.
 */
interface AdminComboQuery
{
    /** A combo that is not deleted, with its slots, choices and savings; or null. */
    public function combo(int $id): ?AdminComboDetail;

    /**
     * Every standard item in every size, hidden ones included, in menu order.
     *
     * @return list<ComboItemOption>
     */
    public function itemOptions(): array;

    /**
     * The sizes (variant labels) of the standard items in a category and its sub-categories.
     *
     * @return list<string>
     */
    public function sizesInCategory(int $categoryId): array;
}
