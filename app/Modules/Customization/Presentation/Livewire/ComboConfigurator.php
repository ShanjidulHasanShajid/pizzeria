<?php

declare(strict_types=1);

namespace App\Modules\Customization\Presentation\Livewire;

use App\Modules\Customization\Application\DTOs\AddComboInput;
use App\Modules\Customization\Application\DTOs\ComboConfiguration;
use App\Modules\Customization\Application\DTOs\ComboPickInput;
use App\Modules\Customization\Application\DTOs\ConfigurableChoice;
use App\Modules\Customization\Application\DTOs\OptionView;
use App\Modules\Customization\Application\DTOs\QuoteComboInput;
use App\Modules\Customization\Application\Ports\ShoppingCart;
use App\Modules\Customization\Application\Queries\ComboConfigurationQuery;
use App\Modules\Customization\Application\UseCases\QuoteCombos;
use App\Modules\Shared\Application\Ports\FileStorage;
use App\Modules\Shared\Domain\Exceptions\DomainException;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The picker of a combo: an item for every slot, the required options of the picked items, quantity and note,
 * with the live price (15.27). Like ProductConfigurator it holds only what the customer chose; prices and rules
 * come from the QuoteCombos use case.
 * Used as <livewire:customization.combo-configurator :combo-id="..." />.
 */
final class ComboConfigurator extends Component
{
    /** Locked: the browser cannot change which combo this component works on. */
    #[Locked]
    public int $comboId;

    /** @var array<int, mixed> slot id => for every pick (0, 1 ...) the chosen choice id or "" */
    public array $picks = [];

    /** @var array<int, mixed> slot id => pick => option group id => option id or "" (groups with at most one pick) */
    public array $single = [];

    /** @var array<int, mixed> slot id => pick => option group id => option ids (groups with several picks) */
    public array $multiple = [];

    /** Locked: it changes only through more() and less(). */
    #[Locked]
    public int $quantity = Quantity::MIN;

    /** For the kitchen. Goes into the cart with the combo. */
    public string $note = '';

    /** Why the cart refused the combo (full, too many of it ...). */
    private ?string $cartProblem = null;

    private ComboConfigurationQuery $query;

    private QuoteCombos $quoteCombos;

    private FileStorage $files;

    private ?ComboConfiguration $configuration = null;

    public function boot(ComboConfigurationQuery $query, QuoteCombos $quoteCombos, FileStorage $files): void
    {
        $this->query = $query;
        $this->quoteCombos = $quoteCombos;
        $this->files = $files;
    }

    /** Every slot starts filled, so a customer who wants the usual only has to answer the required options. */
    public function mount(int $comboId): void
    {
        $this->comboId = $comboId;

        foreach ($this->configuration()->slots ?? [] as $slot) {
            $this->picks[$slot->id] = array_fill(0, $slot->quantity, (string) $slot->startChoice()?->id);
        }

        $this->settleOptions();
    }

    public function updatedPicks(): void
    {
        $this->settleOptions();
    }

    public function more(): void
    {
        $this->quantity = min(Quantity::MAX, $this->quantity + 1);
    }

    public function less(): void
    {
        $this->quantity = max(Quantity::MIN, $this->quantity - 1);
    }

    /** See ProductConfigurator::addToCart(): the picks stay, quantity and note start again. */
    public function addToCart(ShoppingCart $cart): void
    {
        try {
            $cart->addCombo(new AddComboInput($this->comboId, $this->pickInputs(), $this->quantity, $this->note));
        } catch (DomainException $refused) {
            $this->cartProblem = $refused->getMessage();

            return;
        }

        $this->quantity = Quantity::MIN;
        $this->note = '';
        $this->dispatch('cart-changed');
        $this->dispatch('cart-item-added');
    }

    public function render(): View
    {
        $configuration = $this->configuration();
        $chosen = [];
        $options = [];
        $images = [];

        foreach ($configuration->slots ?? [] as $slot) {
            for ($pick = 0; $pick < $slot->quantity; $pick++) {
                $choice = $slot->choice($this->pickedId($slot->id, $pick));
                $chosen[$slot->id][$pick] = $choice;
                $options[$slot->id][$pick] = $choice === null ? [] : $this->optionsOf($slot->id, $pick, $choice);
            }

            foreach ($slot->choices as $choice) {
                $images[$choice->id] = $choice->imagePath === null ? null : $this->files->url($choice->imagePath);
            }
        }

        return view('customization::livewire.combo-configurator', [
            'configuration' => $configuration,
            'chosen' => $chosen,
            'options' => $options,
            'images' => $images,
            'quote' => $configuration === null ? null : $this->quoteCombos->handle([new QuoteComboInput($this->comboId, $this->pickInputs(), $this->quantity)])[0],
            'cartProblem' => $this->cartProblem,
        ]);
    }

    /**
     * Gives every option of the picked items a field of its own, and forgets those of items that are not picked
     * any more. An option that the new item has too stays chosen.
     */
    private function settleOptions(): void
    {
        $single = [];
        $multiple = [];

        foreach ($this->configuration()->slots ?? [] as $slot) {
            for ($pick = 0; $pick < $slot->quantity; $pick++) {
                $single[$slot->id][$pick] = [];
                $multiple[$slot->id][$pick] = [];
                $choice = $slot->choice($this->pickedId($slot->id, $pick));

                if ($choice === null) {
                    continue;
                }

                $options = $this->optionsOf($slot->id, $pick, $choice);

                foreach ($choice->groups as $group) {
                    $offered = array_map(
                        fn (OptionView $option): int => $option->id,
                        array_filter($group->options, fn (OptionView $option): bool => $option->priceFor($choice->sizeTierId) !== null),
                    );
                    $kept = array_map(strval(...), array_values(array_intersect($options[$group->optionGroupId], $offered)));

                    if ($group->maximum === 1) {
                        $single[$slot->id][$pick][$group->optionGroupId] = $kept[0] ?? '';
                    } else {
                        $multiple[$slot->id][$pick][$group->optionGroupId] = $kept;
                    }
                }
            }
        }

        $this->single = $single;
        $this->multiple = $multiple;
    }

    /**
     * An empty pick is left out; the pricing engine then says which slot is not filled.
     *
     * @return list<ComboPickInput>
     */
    private function pickInputs(): array
    {
        $inputs = [];

        foreach ($this->configuration()->slots ?? [] as $slot) {
            for ($pick = 0; $pick < $slot->quantity; $pick++) {
                $choiceId = $this->pickedId($slot->id, $pick);

                if ($choiceId !== null) {
                    $choice = $slot->choice($choiceId);
                    $inputs[] = new ComboPickInput($slot->id, $choiceId, $choice === null ? [] : $this->optionsOf($slot->id, $pick, $choice));
                }
            }
        }

        return $inputs;
    }

    /**
     * The chosen options of one pick.
     *
     * @return array<int, list<int>> option group id => option ids
     */
    private function optionsOf(int $slotId, int $pick, ConfigurableChoice $choice): array
    {
        $options = [];

        foreach ($choice->groups as $group) {
            $given = data_get($group->maximum === 1 ? $this->single : $this->multiple, "{$slotId}.{$pick}.{$group->optionGroupId}");
            $ids = [];

            foreach (is_array($given) ? $given : [$given] as $value) {
                $id = $this->idFrom($value);

                if ($id !== null) {
                    $ids[$id] = $id;
                }
            }

            $options[$group->optionGroupId] = array_values($ids);
        }

        return $options;
    }

    private function pickedId(int $slotId, int $pick): ?int
    {
        return $this->idFrom(data_get($this->picks, "{$slotId}.{$pick}"));
    }

    /** What stands in the browser's fields is never trusted: only whole numbers. */
    private function idFrom(mixed $value): ?int
    {
        return (is_string($value) || is_int($value)) && preg_match('/^[1-9]\d{0,17}$/D', (string) $value) === 1 ? (int) $value : null;
    }

    /** Read once per request. */
    private function configuration(): ?ComboConfiguration
    {
        return $this->configuration ??= $this->query->forCombo($this->comboId);
    }
}
