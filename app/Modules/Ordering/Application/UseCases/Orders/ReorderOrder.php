<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Application\UseCases\Orders;

use App\Modules\Ordering\Application\DTOs\CustomerOrderInput;
use App\Modules\Ordering\Application\DTOs\ReorderResult;
use App\Modules\Ordering\Application\Ports\CartWriter;
use App\Modules\Ordering\Domain\Entities\OrderLine;
use App\Modules\Ordering\Domain\Enums\OrderLineType;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Ordering\Domain\ValueObjects\OrderNumber;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;

/**
 * Puts the items of an old order into the cart, at the prices of today. What cannot be ordered
 * right now is left out and reported. The old order is only read.
 */
final class ReorderOrder
{
    public const UNKNOWN_CHOICE = 'Please choose it on the menu.';

    public function __construct(
        private readonly OrderRepository $orders,
        private readonly CartWriter $cart,
    ) {}

    public function handle(CustomerOrderInput $input): ReorderResult
    {
        $number = OrderNumber::tryFrom($input->number);
        $order = $number === null ? null : $this->orders->findByNumber($number);

        if ($order === null || $order->userId() !== $input->userId) {
            throw EntityNotFound::withId('Order', $input->number);
        }

        $added = 0;
        $problems = [];

        foreach ($order->lines() as $line) {
            $problem = $this->add($line);

            if ($problem === null) {
                $added++;
            } else {
                $problems[] = "{$line->productName()}: {$problem}";
            }
        }

        return new ReorderResult($added, $problems);
    }

    private function add(OrderLine $line): ?string
    {
        $productId = $line->productId();
        $choice = $line->choice();

        if ($productId !== null && $line->type() === OrderLineType::Combo) {
            return $this->cart->addCombo($productId, $line->comboItems(), $line->note(), $line->quantity()->value());
        }

        // Missing in orders from before Phase 14, and when product or size were deleted for good.
        return $productId === null || $choice === null
            ? self::UNKNOWN_CHOICE
            : $this->cart->add($productId, $choice, $line->note(), $line->quantity()->value());
    }
}
