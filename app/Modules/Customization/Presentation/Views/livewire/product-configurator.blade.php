{{--
    $configuration: ProductConfiguration, or null when the product left the menu. $variant: the chosen size or null.
    $choices: group id => option ids. $line: PricedLineView, or null when the choice is refused ($problem says why).
    $cartProblem: why the cart refused the item, or null.
--}}
@use('App\Modules\Shared\Domain\ValueObjects\Quantity')
<div>
    @if ($configuration === null)
        <x-alert type="warning">This item is not on the menu any more.</x-alert>
    @else
        <div class="space-y-6">
            @if (count($configuration->variants) > 1)
                <fieldset>
                    <legend class="text-base font-semibold text-ink">Size</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($configuration->variants as $size)
                            <label wire:key="size-{{ $size->id }}" class="relative {{ $size->isAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}">
                                <input type="radio" name="variantId" value="{{ $size->id }}" wire:model.live="variantId" @disabled(! $size->isAvailable) class="peer sr-only">
                                <span class="block rounded-btn border border-line bg-white px-4 py-2 text-sm peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:font-semibold peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600">
                                    {{ $size->label }} <span class="text-muted">@money($size->price)</span>
                                    @if (! $size->isAvailable)
                                        <span class="text-muted">(sold out)</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif

            @foreach ($configuration->groups as $group)
                <x-customization::option-group wire:key="group-{{ $group->optionGroupId }}" :group="$group" :picked="$choices[$group->optionGroupId] ?? []" :size-tier-id="$variant?->sizeTierId"
                    :path="(string) $group->optionGroupId" :problem="$problemGroupId === $group->optionGroupId ? $problem : null" />
            @endforeach

            <div>
                <label for="kitchen-note" class="mb-1 block text-sm font-medium text-ink">Note for the kitchen</label>
                <textarea id="kitchen-note" rows="2" maxlength="200" wire:model="note" class="field" placeholder="For example: less spicy, please"></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-card border border-line bg-white p-4">
                <div class="flex items-center gap-2" role="group" aria-label="Quantity">
                    <x-button size="sm" variant="outline" wire:click="less" aria-label="One less" :disabled="$quantity <= Quantity::MIN"><x-icon name="minus" class="h-4 w-4" /></x-button>
                    <span class="w-8 text-center font-semibold tabular-nums" aria-live="polite">{{ $quantity }}</span>
                    <x-button size="sm" variant="outline" wire:click="more" aria-label="One more" :disabled="$quantity >= Quantity::MAX"><x-icon name="plus" class="h-4 w-4" /></x-button>
                </div>

                <div class="text-right" aria-live="polite" wire:loading.class="opacity-50">
                    @if ($line)
                        <p class="font-display text-2xl font-bold text-ink">@money($line->lineTotal)</p>
                        @if ($line->quantity > 1)
                            <p class="text-sm text-muted">@money($line->unitPrice) each</p>
                        @endif
                    @elseif ($variant)
                        <p class="font-display text-2xl font-bold text-ink"><span class="text-sm font-normal text-muted">From</span> @money($variant->price)</p>
                    @endif
                </div>

                @if ($problem !== null && $problemGroupId === null)
                    <x-alert type="warning" class="w-full">{{ $problem }}</x-alert>
                @endif

                {{-- When the choice itself is refused, $problem says so already. --}}
                @if ($cartProblem !== null && $problem === null)
                    <x-alert type="error" class="w-full">{{ $cartProblem }}</x-alert>
                @endif

                <x-button size="lg" class="w-full" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" :disabled="$line === null">Add to cart</x-button>
            </div>

            @if ($line && $line->options !== [])
                <div>
                    <h3 class="text-sm font-semibold text-ink">Your choice</h3>
                    <ul class="mt-1 space-y-0.5 text-sm text-muted">
                        @foreach ($line->options as $option)
                            <li wire:key="summary-{{ $option->optionId }}" class="flex justify-between gap-4">
                                <span>{{ $option->groupTitle }}: {{ $option->optionName }}</span>
                                <span>
                                    @if ($option->isFreePick)
                                        <s>@money($option->price)</s> Free
                                    @elseif ($option->charged->isZero())
                                        Free
                                    @else
                                        +@money($option->charged)
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</div>
