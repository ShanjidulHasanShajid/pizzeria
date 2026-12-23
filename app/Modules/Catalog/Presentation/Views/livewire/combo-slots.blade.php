{{--
    The view of the ComboSlots Livewire component. A Livewire view needs ONE root element.
    $combo: AdminComboDetail. $items: category name => list<ComboItemOption>.
    $categories: id => name. $sizes: slot id => the sizes of the category chosen for "add many".
    No form elements: this component stands on the product page next to the product form.
--}}
<div class="space-y-6">
    {{-- "You save" at the saved prices (15.18). The amount comes from the pricing engine. --}}
    <div class="rounded-card border border-line bg-cream p-4 text-sm">
        <p>Bundle price: <x-money :amount="$combo->bundlePrice" /></p>
        @if ($combo->savings->isZero())
            <p class="mt-1 text-muted">No "You save" label yet. It appears when the default choices cost more on their own than in the combo.</p>
        @else
            <p class="mt-1 font-semibold text-accent-700">Customers see: You save @money($combo->savings)</p>
            <p class="mt-1 text-muted">Compared with buying the default choices one by one.</p>
        @endif
    </div>

    @if ($status !== '')
        <p class="text-sm text-accent-700" role="status">{{ $status }}</p>
    @endif
    @error('ids')
        <x-alert type="error">{{ $message }}</x-alert>
    @enderror

    {{-- The list is always there (also when empty), so admin.js can make it draggable on page load. --}}
    <ul data-sortable aria-label="Slots" class="space-y-4" x-data x-on:sorted="$wire.reorder($event.detail.ids)">
        @foreach ($combo->slots as $slot)
            <li data-id="{{ $slot->id }}" wire:key="slot-{{ $slot->id }}" class="rounded-card border border-line bg-white p-4">
                <div class="flex flex-wrap items-end gap-3">
                    <button type="button" data-handle aria-label="Drag {{ $slot->name }} to reorder" class="cursor-grab pb-2 text-muted hover:text-ink">
                        <x-icon name="bars-3" class="h-5 w-5" />
                    </button>
                    <div class="min-w-0 flex-1 basis-48">
                        <label class="mb-1 block text-xs font-medium text-muted" for="slot-name-{{ $slot->id }}">Slot name</label>
                        <input id="slot-name-{{ $slot->id }}" type="text" maxlength="100" class="field" wire:model="rows.{{ $slot->id }}.name">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted" for="slot-quantity-{{ $slot->id }}">Picks</label>
                        <input id="slot-quantity-{{ $slot->id }}" type="number" min="1" max="20" class="field w-20" wire:model="rows.{{ $slot->id }}.quantity">
                    </div>
                    <x-button size="sm" wire:click="saveSlot({{ $slot->id }})">Save slot</x-button>
                    <x-button size="sm" variant="danger" wire:click="removeSlot({{ $slot->id }})"
                        wire:confirm="Remove this slot and its choices from the combo?">Remove slot</x-button>
                </div>
                <x-form.error :name="'rows.'.$slot->id.'.name'" />
                <x-form.error :name="'rows.'.$slot->id.'.quantity'" />

                @if ($slot->choices === [])
                    <p class="mt-4 text-sm text-muted">No choices yet. The combo cannot be published before this slot has one.</p>
                @else
                    <ul aria-label="Choices of {{ $slot->name }}" class="mt-4 divide-y divide-line border-y border-line">
                        @foreach ($slot->choices as $choice)
                            <li wire:key="choice-{{ $choice->id }}" class="py-2">
                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="min-w-0 flex-1 basis-48 text-sm">
                                        <span class="font-medium">{{ $choice->productName }}</span>
                                        <span class="text-muted">{{ $choice->variantLabel }}, @money($choice->price)</span>
                                        @if ($choice->isDefault)
                                            <x-badge variant="veg">Default</x-badge>
                                        @endif
                                        @if ($choice->problem)
                                            <x-badge variant="soldout">{{ $choice->problem }}</x-badge>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="text-xs font-medium text-muted" for="upcharge-{{ $choice->id }}">Upcharge (৳)</label>
                                        <input id="upcharge-{{ $choice->id }}" type="text" inputmode="decimal" class="field w-24" wire:model="upcharges.{{ $choice->id }}">
                                        <x-button size="sm" variant="outline" wire:click="saveUpcharge({{ $slot->id }}, {{ $choice->id }})"
                                            aria-label="Save the upcharge of {{ $choice->productName }}">Save</x-button>
                                    </div>
                                    @unless ($choice->isDefault)
                                        <x-button size="sm" variant="outline" wire:click="makeDefault({{ $slot->id }}, {{ $choice->id }})"
                                            aria-label="Make {{ $choice->productName }} the default">Make default</x-button>
                                    @endunless
                                    <button type="button" class="rounded p-1 text-red-700 hover:text-red-900" wire:click="removeChoice({{ $slot->id }}, {{ $choice->id }})"
                                        aria-label="Remove {{ $choice->productName }}, {{ $choice->variantLabel }}"><x-icon name="trash" class="h-5 w-5" /></button>
                                </div>
                                <x-form.error :name="'upcharges.'.$choice->id" />
                            </li>
                        @endforeach
                    </ul>
                @endif

                @php($taken = array_map(fn ($choice) => $choice->variantId, $slot->choices))
                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="min-w-0 flex-1 basis-56">
                        <label class="mb-1 block text-xs font-medium text-muted" for="new-choice-{{ $slot->id }}">Add one item</label>
                        <select id="new-choice-{{ $slot->id }}" class="field" wire:model="newChoice.{{ $slot->id }}.variantId">
                            <option value="">Choose an item</option>
                            @foreach ($items as $categoryName => $options)
                                <optgroup label="{{ $categoryName }}">
                                    @foreach ($options as $option)
                                        @continue(in_array($option->variantId, $taken, true))
                                        <option value="{{ $option->variantId }}">{{ $option->productName }}, {{ $option->variantLabel }} (@money($option->price))</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted" for="new-choice-upcharge-{{ $slot->id }}">Upcharge (৳)</label>
                        <input id="new-choice-upcharge-{{ $slot->id }}" type="text" inputmode="decimal" class="field w-24" wire:model="newChoice.{{ $slot->id }}.upcharge">
                    </div>
                    <x-button size="sm" wire:click="addChoice({{ $slot->id }})" wire:loading.attr="disabled" wire:target="addChoice">Add</x-button>
                </div>
                <x-form.error :name="'newChoice.'.$slot->id.'.variantId'" />
                <x-form.error :name="'newChoice.'.$slot->id.'.upcharge'" />

                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <div class="min-w-0 flex-1 basis-40">
                        <label class="mb-1 block text-xs font-medium text-muted" for="bulk-category-{{ $slot->id }}">Or add a whole category</label>
                        <select id="bulk-category-{{ $slot->id }}" class="field" wire:model.live="bulk.{{ $slot->id }}.categoryId">
                            <option value="">Choose a category</option>
                            @foreach ($categories as $categoryId => $categoryName)
                                <option value="{{ $categoryId }}">{{ $categoryName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="basis-36">
                        <label class="mb-1 block text-xs font-medium text-muted" for="bulk-size-{{ $slot->id }}">In size</label>
                        <select id="bulk-size-{{ $slot->id }}" class="field" wire:model="bulk.{{ $slot->id }}.size" @disabled($sizes[$slot->id] === [])>
                            <option value="">Choose a size</option>
                            @foreach ($sizes[$slot->id] as $size)
                                <option value="{{ $size }}">{{ $size }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-muted" for="bulk-upcharge-{{ $slot->id }}">Upcharge (৳)</label>
                        <input id="bulk-upcharge-{{ $slot->id }}" type="text" inputmode="decimal" class="field w-24" wire:model="bulk.{{ $slot->id }}.upcharge">
                    </div>
                    <x-button size="sm" variant="outline" wire:click="bulkAdd({{ $slot->id }})" wire:loading.attr="disabled" wire:target="bulkAdd">Add all</x-button>
                </div>
                @foreach (['categoryId', 'size', 'upcharge'] as $field)
                    <x-form.error :name="'bulk.'.$slot->id.'.'.$field" />
                @endforeach
            </li>
        @endforeach
    </ul>

    <div class="rounded-card border border-dashed border-stone-300 bg-white p-4">
        <h3 class="text-sm font-semibold">Add a slot</h3>
        @if ($combo->isPublished)
            <p class="mt-2 text-sm text-muted">This combo is on the site and a new slot is empty at first. Switch off "Published" below and save, then add the slot.</p>
        @else
            <div class="mt-3 flex flex-wrap items-end gap-3">
                <div class="min-w-0 flex-1 basis-48">
                    <label class="mb-1 block text-xs font-medium text-muted" for="new-slot-name">Slot name</label>
                    <input id="new-slot-name" type="text" maxlength="100" placeholder="Choose your pizzas" class="field" wire:model="newSlot.name">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-muted" for="new-slot-quantity">Picks</label>
                    <input id="new-slot-quantity" type="number" min="1" max="20" class="field w-20" wire:model="newSlot.quantity">
                </div>
                <x-button size="sm" wire:click="addSlot" wire:loading.attr="disabled" wire:target="addSlot">Add slot</x-button>
            </div>
            <x-form.error name="newSlot.name" />
            <x-form.error name="newSlot.quantity" />
        @endif
    </div>
</div>
