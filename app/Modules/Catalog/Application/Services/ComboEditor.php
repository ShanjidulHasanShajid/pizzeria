<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Services;

use App\Modules\Catalog\Domain\Entities\Product;
use App\Modules\Catalog\Domain\Enums\ProductType;
use App\Modules\Catalog\Domain\Repositories\ProductRepository;
use App\Modules\Shared\Application\Ports\TransactionManager;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use Closure;

/**
 * What every combo use case does around its own step: load the combo, change it, save it,
 * all in one transaction. A broken rule (InvalidCombo) stops it before anything is saved.
 */
final class ComboEditor
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly TransactionManager $transactions,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(Product): TResult  $change
     * @return TResult
     */
    public function change(int $comboId, Closure $change): mixed
    {
        return $this->transactions->run(function () use ($comboId, $change): mixed {
            $combo = $this->products->find($comboId);

            if ($combo === null || $combo->type() !== ProductType::Combo) {
                throw EntityNotFound::withId('Combo', $comboId);
            }

            $result = $change($combo);
            $this->products->save($combo);

            return $result;
        });
    }
}
