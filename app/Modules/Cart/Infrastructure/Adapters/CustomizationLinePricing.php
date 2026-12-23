<?php

declare(strict_types=1);

namespace App\Modules\Cart\Infrastructure\Adapters;

use App\Modules\Cart\Application\DTOs\ComboPickInput as CartComboPick;
use App\Modules\Cart\Application\DTOs\ComboToPrice;
use App\Modules\Cart\Application\DTOs\LineQuote;
use App\Modules\Cart\Application\DTOs\LineToPrice;
use App\Modules\Cart\Application\DTOs\PricedCartOption;
use App\Modules\Cart\Application\DTOs\PricedComboItem;
use App\Modules\Cart\Application\Ports\LinePricing;
use App\Modules\Customization\Application\DTOs\ComboPickInput;
use App\Modules\Customization\Application\DTOs\PricedComboItemView;
use App\Modules\Customization\Application\DTOs\PricedOptionView;
use App\Modules\Customization\Application\DTOs\QuoteComboInput;
use App\Modules\Customization\Application\DTOs\QuotedCombo;
use App\Modules\Customization\Application\DTOs\QuotedLine;
use App\Modules\Customization\Application\DTOs\QuoteLineInput;
use App\Modules\Customization\Application\UseCases\QuoteCombos;
use App\Modules\Customization\Application\UseCases\QuoteLines;

/**
 * Asks the pricing engine, through the Application layer of the Customization module.
 */
final class CustomizationLinePricing implements LinePricing
{
    public function __construct(
        private readonly QuoteLines $quoteLines,
        private readonly QuoteCombos $quoteCombos,
    ) {}

    public function quote(array $lines): array
    {
        $quotes = $this->quoteLines->handle(array_map(
            fn (LineToPrice $line): QuoteLineInput => new QuoteLineInput($line->productId, $line->variantId, $line->choices, $line->quantity),
            $lines,
        ));

        return array_map($this->toQuote(...), $quotes);
    }

    public function quoteCombos(array $combos): array
    {
        $quotes = $this->quoteCombos->handle(array_map(
            fn (ComboToPrice $combo): QuoteComboInput => new QuoteComboInput(
                $combo->comboId,
                array_map(fn (CartComboPick $pick): ComboPickInput => new ComboPickInput($pick->slotId, $pick->choiceId, $pick->options), $combo->picks),
                $combo->quantity,
            ),
            $combos,
        ));

        return array_map($this->toComboQuote(...), $quotes);
    }

    private function toComboQuote(QuotedCombo $quoted): LineQuote
    {
        $combo = $quoted->combo;

        return $combo === null
            ? LineQuote::refused((string) $quoted->problem)
            : LineQuote::combo($combo->variantId, array_map($this->toComboItem(...), $combo->items), $combo->unitPrice, $combo->lineTotal);
    }

    private function toComboItem(PricedComboItemView $item): PricedComboItem
    {
        $optionIds = [];

        foreach ($item->options as $option) {
            $optionIds[$option->optionGroupId][] = $option->optionId;
        }

        return new PricedComboItem(
            $item->slotId,
            $item->slotName,
            $item->choiceId,
            $item->productId,
            $item->productName,
            $item->variantLabel,
            $item->quantity,
            $item->upcharge,
            $this->toOptions($item->options),
            $optionIds,
        );
    }

    private function toQuote(QuotedLine $quoted): LineQuote
    {
        $line = $quoted->line;

        if ($line === null) {
            return LineQuote::refused((string) $quoted->problem);
        }

        return LineQuote::priced(
            $line->variantLabel,
            $this->toOptions($line->options),
            $line->unitPrice,
            $line->lineTotal,
        );
    }

    /**
     * @param  list<PricedOptionView>  $options
     * @return list<PricedCartOption>
     */
    private function toOptions(array $options): array
    {
        return array_map(fn (PricedOptionView $option): PricedCartOption => new PricedCartOption(
            $option->groupTitle,
            $option->optionName,
            $option->charged,
            $option->isFreePick,
        ), $options);
    }
}
