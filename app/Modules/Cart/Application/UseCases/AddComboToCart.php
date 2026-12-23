<?php

declare(strict_types=1);

namespace App\Modules\Cart\Application\UseCases;

use App\Modules\Cart\Application\DTOs\AddComboToCartInput;
use App\Modules\Cart\Application\DTOs\ComboPickInput;
use App\Modules\Cart\Application\DTOs\ComboToPrice;
use App\Modules\Cart\Application\Ports\LinePricing;
use App\Modules\Cart\Application\Services\CartEditor;
use App\Modules\Cart\Application\Services\CartPricer;
use App\Modules\Cart\Domain\Entities\Cart;
use App\Modules\Cart\Domain\Entities\CartLine;
use App\Modules\Cart\Domain\Exceptions\CartRejected;
use App\Modules\Cart\Domain\ValueObjects\ChosenOptions;
use App\Modules\Cart\Domain\ValueObjects\ComboPick;
use App\Modules\Cart\Domain\ValueObjects\ComboPicks;
use App\Modules\Cart\Domain\ValueObjects\KitchenNote;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * Puts a combo with its picked items into the cart. The pricing engine checks that it is a combo that is
 * on sale now, that every slot is filled and that every item can be ordered; otherwise it is refused.
 */
final class AddComboToCart
{
    public function __construct(
        private readonly LinePricing $pricing,
        private readonly CartEditor $editor,
    ) {}

    public function handle(AddComboToCartInput $input): void
    {
        $picks = ComboPicks::of(...array_map(
            fn (ComboPickInput $pick): ComboPick => ComboPick::of($pick->slotId, $pick->choiceId, ChosenOptions::of($pick->options)),
            $input->picks,
        ));
        $note = KitchenNote::of($input->note);
        $quantity = Quantity::of($input->quantity);

        $quote = $this->pricing->quoteCombos([ComboToPrice::fromPicks($input->comboId, $picks, $quantity)])[0];

        if ($quote->unitPrice === null || $quote->bundleVariantId === null) {
            throw CartRejected::notOrderable($quote->problem ?? CartPricer::GONE);
        }

        $line = CartLine::combo($input->comboId, $quote->bundleVariantId, $picks, $note, $quantity, $quote->unitPrice);

        $this->editor->editOrCreate(fn (Cart $cart) => $cart->addLine($line));
    }
}
