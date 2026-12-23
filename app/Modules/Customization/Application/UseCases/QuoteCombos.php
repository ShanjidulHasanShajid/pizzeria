<?php

declare(strict_types=1);

namespace App\Modules\Customization\Application\UseCases;

use App\Modules\Customization\Application\DTOs\ComboPickInput;
use App\Modules\Customization\Application\DTOs\PricedComboView;
use App\Modules\Customization\Application\DTOs\QuoteComboInput;
use App\Modules\Customization\Application\DTOs\QuotedCombo;
use App\Modules\Customization\Application\Ports\PricingComboSource;
use App\Modules\Customization\Domain\Entities\OptionGroup;
use App\Modules\Customization\Domain\Entities\ProductOptionGroup;
use App\Modules\Customization\Domain\Exceptions\PricingFailed;
use App\Modules\Customization\Domain\Repositories\OptionGroupRepository;
use App\Modules\Customization\Domain\Repositories\ProductOptionGroupRepository;
use App\Modules\Customization\Domain\Services\PricingEngine;
use App\Modules\Customization\Domain\ValueObjects\ComboPick;
use App\Modules\Customization\Domain\ValueObjects\ComboSelection;
use App\Modules\Customization\Domain\ValueObjects\PricingCombo;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Domain\Exceptions\DomainException;
use App\Modules\Shared\Domain\ValueObjects\Quantity;

/**
 * QuoteLines for combos: many at once for the cart, loaded once for all of them. A refused combo
 * is an answer, not an exception. The clock decides whether a limited offer is running.
 */
final class QuoteCombos
{
    public function __construct(
        private readonly PricingComboSource $combos,
        private readonly ProductOptionGroupRepository $attachments,
        private readonly OptionGroupRepository $groups,
        private readonly PricingEngine $engine,
        private readonly Clock $clock,
    ) {}

    /**
     * @param  array<int, QuoteComboInput>  $inputs
     * @return array<int, QuotedCombo> one answer per input, with the same keys
     */
    public function handle(array $inputs): array
    {
        if ($inputs === []) {
            return [];
        }

        $combos = $this->combos->findMany(array_values(array_unique(
            array_map(fn (QuoteComboInput $input): int => $input->comboId, $inputs),
        )));
        $attachments = $this->attachments->forProducts($this->pickedProductIds($inputs, $combos));
        $groups = $this->groups->findByIds(array_values(array_unique(array_map(
            fn (ProductOptionGroup $attachment): int => $attachment->optionGroupId(),
            $attachments,
        ))));

        return array_map(
            fn (QuoteComboInput $input): QuotedCombo => $this->quote($input, $combos[$input->comboId] ?? null, $attachments, $groups),
            $inputs,
        );
    }

    /**
     * Only the picked items need their options, not every choice of the combo.
     *
     * @param  array<int, QuoteComboInput>  $inputs
     * @param  array<int, PricingCombo>  $combos
     * @return list<int>
     */
    private function pickedProductIds(array $inputs, array $combos): array
    {
        $ids = [];

        foreach ($inputs as $input) {
            $picked = array_map(fn (ComboPickInput $pick): int => $pick->choiceId, $input->picks);

            foreach (isset($combos[$input->comboId]) ? $combos[$input->comboId]->slots() : [] as $slot) {
                foreach ($picked as $choiceId) {
                    $item = $slot->choice($choiceId)?->item();

                    if ($item !== null) {
                        $ids[$item->id()] = $item->id();
                    }
                }
            }
        }

        return array_values($ids);
    }

    /**
     * @param  list<ProductOptionGroup>  $attachments
     * @param  list<OptionGroup>  $groups
     */
    private function quote(QuoteComboInput $input, ?PricingCombo $combo, array $attachments, array $groups): QuotedCombo
    {
        if ($combo === null) {
            return QuotedCombo::refused('This item is no longer on the menu.');
        }

        try {
            $picks = [];

            foreach ($input->picks as $pick) {
                $picks[$pick->slotId][] = ComboPick::of($pick->choiceId, $pick->options);
            }

            $selection = ComboSelection::of($input->comboId, $picks, Quantity::of($input->quantity));

            return QuotedCombo::priced(PricedComboView::fromPricedCombo(
                $this->engine->priceCombo($combo, $selection, $attachments, $groups, $this->clock->now()),
            ));
        } catch (PricingFailed $refused) {
            return QuotedCombo::refused($refused->getMessage(), $refused->comboSlotId, $refused->optionGroupId);
        } catch (DomainException $refused) {
            return QuotedCombo::refused($refused->getMessage());
        }
    }
}
