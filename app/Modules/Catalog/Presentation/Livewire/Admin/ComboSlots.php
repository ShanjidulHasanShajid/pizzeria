<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation\Livewire\Admin;

use App\Modules\Catalog\Application\DTOs\AddComboChoiceInput;
use App\Modules\Catalog\Application\DTOs\AddComboSlotInput;
use App\Modules\Catalog\Application\DTOs\AdminComboDetail;
use App\Modules\Catalog\Application\DTOs\BulkAddComboChoicesInput;
use App\Modules\Catalog\Application\DTOs\ChangeComboUpchargeInput;
use App\Modules\Catalog\Application\DTOs\ComboChoiceInput;
use App\Modules\Catalog\Application\DTOs\ComboItemOption;
use App\Modules\Catalog\Application\DTOs\ComboSlotInput;
use App\Modules\Catalog\Application\DTOs\ReorderComboSlotsInput;
use App\Modules\Catalog\Application\DTOs\UpdateComboSlotInput;
use App\Modules\Catalog\Application\Queries\AdminCatalogQuery;
use App\Modules\Catalog\Application\Queries\AdminComboQuery;
use App\Modules\Catalog\Application\UseCases\Combos\AddComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\AddComboSlot;
use App\Modules\Catalog\Application\UseCases\Combos\BulkAddComboChoices;
use App\Modules\Catalog\Application\UseCases\Combos\ChangeComboUpcharge;
use App\Modules\Catalog\Application\UseCases\Combos\RemoveComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\RemoveComboSlot;
use App\Modules\Catalog\Application\UseCases\Combos\ReorderComboSlots;
use App\Modules\Catalog\Application\UseCases\Combos\SetDefaultComboChoice;
use App\Modules\Catalog\Application\UseCases\Combos\UpdateComboSlot;
use App\Modules\Catalog\Domain\Entities\ComboSlot;
use App\Modules\Catalog\Domain\Exceptions\InvalidCombo;
use App\Modules\Shared\Domain\Exceptions\EntityNotFound;
use App\Modules\Shared\Domain\Exceptions\ValidationFailed;
use App\Modules\Shared\Domain\ValueObjects\Money;
use App\Modules\Shared\Domain\ValueObjects\Quantity;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The Combo section of the product form (15.17, 15.18): slots, their choices, bulk add and
 * "You save". Every action calls one use case and saves at once.
 * Used as <livewire:catalog.admin.combo-slots :combo-id="..." />.
 */
final class ComboSlots extends Component
{
    private const TAKA = 'regex:/^\d{1,7}(\.\d{1,2})?$/';

    private const NEW_CHOICE = ['variantId' => '', 'upcharge' => '0'];

    private const NEW_BULK = ['categoryId' => '', 'size' => '', 'upcharge' => '0'];

    /** Locked: the browser cannot change which combo this component works on. */
    #[Locked]
    public int $comboId;

    /** @var array<int, array{name: string, quantity: int|string}> slot id => form fields */
    public array $rows = [];

    /** @var array<int, string> choice id => upcharge in taka */
    public array $upcharges = [];

    /** @var array{name: string, quantity: int|string} */
    public array $newSlot = ['name' => '', 'quantity' => 1];

    /** @var array<int, array{variantId: int|string, upcharge: string}> slot id => the "add one item" fields */
    public array $newChoice = [];

    /** @var array<int, array{categoryId: int|string, size: string, upcharge: string}> slot id => the "add many" fields */
    public array $bulk = [];

    public string $status = '';

    private AdminComboQuery $query;

    private AdminCatalogQuery $catalog;

    /** Runs on every request, so also on /livewire/update: the gate is checked here again. */
    public function boot(AdminComboQuery $query, AdminCatalogQuery $catalog): void
    {
        abort_unless(Gate::allows('manage-catalog'), 403);

        $this->query = $query;
        $this->catalog = $catalog;
    }

    public function mount(int $comboId): void
    {
        $this->comboId = $comboId;
        $this->addMissingFields($this->combo());
    }

    public function addSlot(AddComboSlot $addSlot): void
    {
        $this->validateSlot('newSlot');

        $this->run('newSlot.name', fn () => $addSlot->handle(new AddComboSlotInput(
            $this->comboId,
            $this->newSlot['name'],
            (int) $this->newSlot['quantity'],
        )));

        $this->reset('newSlot');
        $this->status = 'Slot added. Now add its choices.';
    }

    public function saveSlot(UpdateComboSlot $updateSlot, int $slotId): void
    {
        $this->validateSlot("rows.{$slotId}");

        $this->run("rows.{$slotId}.name", fn () => $updateSlot->handle(new UpdateComboSlotInput(
            $this->comboId,
            $slotId,
            $this->rows[$slotId]['name'],
            (int) $this->rows[$slotId]['quantity'],
        )));

        $this->status = 'Slot saved.';
    }

    public function removeSlot(RemoveComboSlot $removeSlot, int $slotId): void
    {
        $this->run("rows.{$slotId}.name", fn () => $removeSlot->handle(new ComboSlotInput($this->comboId, $slotId)));
        unset($this->rows[$slotId], $this->newChoice[$slotId], $this->bulk[$slotId]);
        $this->status = 'Slot removed.';
    }

    /**
     * @param  array<int, int|string>  $ids  sent by the drag-and-drop list
     */
    public function reorder(ReorderComboSlots $reorderSlots, array $ids): void
    {
        $slotIds = array_values(array_map(fn (int|string $id): int => (int) $id, $ids));

        $this->run('ids', fn () => $reorderSlots->handle(new ReorderComboSlotsInput($this->comboId, $slotIds)));
        $this->status = 'New order saved.';
    }

    public function addChoice(AddComboChoice $addChoice, int $slotId): void
    {
        $prefix = "newChoice.{$slotId}";
        $this->validate(
            ["{$prefix}.variantId" => ['required', 'integer'], "{$prefix}.upcharge" => ['required', 'string', self::TAKA]],
            ["{$prefix}.variantId.required" => 'Choose an item first.', ...$this->upchargeMessages($prefix)],
        );

        // The browser sends only the size. Which product it belongs to is looked up here.
        $variantId = (int) $this->newChoice[$slotId]['variantId'];
        $item = array_find($this->query->itemOptions(), fn (ComboItemOption $option): bool => $option->variantId === $variantId)
            ?? throw ValidationException::withMessages(["{$prefix}.variantId" => 'Choose an existing item.']);

        $this->run("{$prefix}.variantId", fn () => $addChoice->handle(new AddComboChoiceInput(
            $this->comboId,
            $slotId,
            $item->productId,
            $item->variantId,
            Money::fromTaka($this->newChoice[$slotId]['upcharge']),
        )));

        $this->newChoice[$slotId] = self::NEW_CHOICE;
        $this->status = "\"{$item->productName}\" added.";
    }

    public function bulkAdd(BulkAddComboChoices $bulkAdd, int $slotId): void
    {
        $prefix = "bulk.{$slotId}";
        $this->validate([
            "{$prefix}.categoryId" => ['required', 'integer'],
            "{$prefix}.size" => ['required', 'string'],
            "{$prefix}.upcharge" => ['required', 'string', self::TAKA],
        ], [
            "{$prefix}.categoryId.required" => 'Choose a category first.',
            "{$prefix}.size.required" => 'Choose a size.',
            ...$this->upchargeMessages($prefix),
        ]);

        $result = $this->run("{$prefix}.categoryId", fn () => $bulkAdd->handle(new BulkAddComboChoicesInput(
            $this->comboId,
            $slotId,
            (int) $this->bulk[$slotId]['categoryId'],
            $this->bulk[$slotId]['size'],
            Money::fromTaka($this->bulk[$slotId]['upcharge']),
        )));

        $this->bulk[$slotId] = self::NEW_BULK;
        $this->status = "{$result->added} added".($result->alreadyOffered === 0 ? '.' : ", {$result->alreadyOffered} were there already.");
    }

    public function saveUpcharge(ChangeComboUpcharge $changeUpcharge, int $slotId, int $choiceId): void
    {
        $field = "upcharges.{$choiceId}";
        $this->validate([$field => ['required', 'string', self::TAKA]], [
            "{$field}.required" => 'Enter 0 for no upcharge.',
            "{$field}.regex" => 'Enter the upcharge in taka, for example 100.',
        ]);

        $this->run($field, fn () => $changeUpcharge->handle(new ChangeComboUpchargeInput(
            $this->comboId,
            $slotId,
            $choiceId,
            Money::fromTaka($this->upcharges[$choiceId]),
        )));

        $this->status = 'Upcharge saved.';
    }

    public function makeDefault(SetDefaultComboChoice $setDefault, int $slotId, int $choiceId): void
    {
        $this->run("upcharges.{$choiceId}", fn () => $setDefault->handle(new ComboChoiceInput($this->comboId, $slotId, $choiceId)));
        $this->status = 'Default choice changed.';
    }

    public function removeChoice(RemoveComboChoice $removeChoice, int $slotId, int $choiceId): void
    {
        $this->run("upcharges.{$choiceId}", fn () => $removeChoice->handle(new ComboChoiceInput($this->comboId, $slotId, $choiceId)));
        unset($this->upcharges[$choiceId]);
        $this->status = 'Choice removed.';
    }

    /** Another category has other sizes. */
    public function updatedBulk(mixed $value, string $key): void
    {
        [$slotId, $field] = [(int) $key, substr((string) strrchr($key, '.'), 1)];

        if ($field === 'categoryId') {
            $this->bulk[$slotId]['size'] = '';
        }
    }

    public function render(): View
    {
        $combo = $this->combo();
        $this->addMissingFields($combo);

        $items = [];

        foreach ($this->query->itemOptions() as $option) {
            $items[$option->categoryName][] = $option;
        }

        return view('catalog::livewire.combo-slots', [
            'combo' => $combo,
            'items' => $items,
            'categories' => $this->categoryOptions(),
            'sizes' => $this->sizesPerSlot(),
        ]);
    }

    private function combo(): AdminComboDetail
    {
        return $this->query->combo($this->comboId) ?? abort(404);
    }

    /** New slots and choices get form fields; fields with unsaved typing are left alone. */
    private function addMissingFields(AdminComboDetail $combo): void
    {
        foreach ($combo->slots as $slot) {
            $this->rows[$slot->id] ??= ['name' => $slot->name, 'quantity' => $slot->quantity];
            $this->newChoice[$slot->id] ??= self::NEW_CHOICE;
            $this->bulk[$slot->id] ??= self::NEW_BULK;

            foreach ($slot->choices as $choice) {
                $this->upcharges[$choice->id] ??= $choice->upchargeTaka;
            }
        }
    }

    /**
     * @return array<int, string> category id => name, sub-categories as "Drinks › Milkshakes"
     */
    private function categoryOptions(): array
    {
        $options = [];

        foreach ($this->catalog->categoryTable() as $row) {
            $options[$row->id] = $row->parentName === null ? $row->name : $row->parentName.' › '.$row->name;
        }

        return $options;
    }

    /**
     * @return array<int, list<string>> slot id => the sizes in the category chosen there
     */
    private function sizesPerSlot(): array
    {
        $sizes = [];

        foreach ($this->bulk as $slotId => $fields) {
            $categoryId = (int) $fields['categoryId'];
            $sizes[$slotId] = $categoryId === 0 ? [] : $this->query->sizesInCategory($categoryId);
        }

        return $sizes;
    }

    private function validateSlot(string $prefix): void
    {
        $this->validate([
            "{$prefix}.name" => ['required', 'string', 'max:'.ComboSlot::NAME_MAX_LENGTH],
            "{$prefix}.quantity" => ['required', 'integer', 'between:'.Quantity::MIN.','.Quantity::MAX],
        ], ["{$prefix}.name.required" => 'Give the slot a name, for example "Choose your pizzas".'], [
            "{$prefix}.name" => 'name',
            "{$prefix}.quantity" => 'number of picks',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function upchargeMessages(string $prefix): array
    {
        return [
            "{$prefix}.upcharge.required" => 'Enter 0 for no upcharge.',
            "{$prefix}.upcharge.regex" => 'Enter the upcharge in taka, for example 100.',
        ];
    }

    /**
     * Runs a use case. A broken combo rule is shown under the given field.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $action
     * @return TResult
     */
    private function run(string $field, Closure $action): mixed
    {
        $this->status = '';

        try {
            return $action();
        } catch (InvalidCombo $rule) {
            throw ValidationException::withMessages([$field => $rule->getMessage()]);
        } catch (ValidationFailed $failure) {
            throw ValidationException::withMessages([$field => array_merge(...array_values($failure->errors()))]);
        } catch (EntityNotFound) {
            abort(404);
        }
    }
}
