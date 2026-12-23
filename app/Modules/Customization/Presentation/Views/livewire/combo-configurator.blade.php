{{--
    $configuration: ComboConfiguration, or null when the combo left the menu. $chosen: slot id => pick => ConfigurableChoice or null.
    $options: slot id => pick => option group id => chosen option ids.
    $images: choice id => address or null. $quote: QuotedCombo, with the price or the problem.
    $cartProblem: why the cart refused the combo, or null.
--}}
@use('App\Modules\Shared\Domain\ValueObjects\Quantity')
@inject('money', 'App\Modules\Shared\Presentation\Support\MoneyFormatter')
<div>
    @if ($configuration === null)
        <x-alert type="warning">This combo is not on the menu any more.</x-alert>
    @else
        <div class="space-y-6">
            @foreach ($configuration->slots as $slot)
                @php
                    $hasProblem = $quote->slotId === $slot->id;
                    $isFixed = count($slot->choices) === 1;
                @endphp
                <fieldset wire:key="slot-{{ $slot->id }}" class="min-w-0" @if ($hasProblem) aria-describedby="slot-problem-{{ $slot->id }}" @endif>
                    <legend class="text-base font-semibold text-ink">{{ $slot->name }}</legend>

                    @if ($slot->choices === [])
                        <p class="mt-1 text-sm text-muted">Nothing to choose from right now.</p>
                    @elseif ($isFixed)
                        <p class="mt-1 text-sm text-ink">
                            {{ $slot->quantity }} × {{ $slot->choices[0]->label() }}
                            @if (! $slot->choices[0]->isAvailable)
                                <span class="text-muted">(sold out)</span>
                            @elseif (! $slot->choices[0]->upcharge->isZero())
                                <span class="text-muted">+@money($slot->choices[0]->upcharge) each</span>
                            @endif
                        </p>
                    @else
                        <p class="text-sm text-muted">Choose {{ $slot->quantity }}{{ $slot->quantity > 1 ? '. The same one twice is fine.' : '' }}</p>
                    @endif

                    @if (! $isFixed && $slot->quantity === 1 && $slot->choices !== [])
                        <div class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
                            @foreach ($slot->choices as $choice)
                                <label wire:key="choice-{{ $choice->id }}" class="flex items-center gap-3 px-4 py-2.5 text-sm {{ $choice->isAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}">
                                    <input type="radio" name="slot-{{ $slot->id }}" value="{{ $choice->id }}" wire:model.live="picks.{{ $slot->id }}.0" @disabled(! $choice->isAvailable) class="h-4 w-4 border-stone-400 text-brand-600 focus:ring-brand-600">
                                    <img src="{{ $images[$choice->id] ?? asset('images/placeholder.svg') }}" alt="" loading="lazy" class="h-10 w-10 shrink-0 rounded object-cover">
                                    <span class="min-w-0 flex-1">{{ $choice->label() }}</span>
                                    <span class="shrink-0 text-muted">
                                        @if (! $choice->isAvailable)
                                            Sold out
                                        @elseif (! $choice->upcharge->isZero())
                                            +@money($choice->upcharge)
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    @for ($pick = 0; $pick < $slot->quantity; $pick++)
                        @php
                            $choice = $chosen[$slot->id][$pick];
                        @endphp
                        <div wire:key="pick-{{ $slot->id }}-{{ $pick }}">
                            @if (! $isFixed && $slot->quantity > 1 && $slot->choices !== [])
                                <div class="mt-2 flex items-center gap-3">
                                    <label for="pick-{{ $slot->id }}-{{ $pick }}" class="w-6 shrink-0 text-sm font-semibold text-muted"><span class="sr-only">{{ $slot->name }}, number</span> {{ $pick + 1 }}</label>
                                    <img src="{{ ($choice === null ? null : $images[$choice->id]) ?? asset('images/placeholder.svg') }}" alt="" class="h-10 w-10 shrink-0 rounded object-cover">
                                    <select id="pick-{{ $slot->id }}-{{ $pick }}" wire:model.live="picks.{{ $slot->id }}.{{ $pick }}" class="field min-w-0 flex-1">
                                        <option value="">Choose one</option>
                                        @foreach ($slot->choices as $item)
                                            <option value="{{ $item->id }}" @disabled(! $item->isAvailable)>{{ $item->label() }}{{ $item->isAvailable ? '' : ' (sold out)' }}{{ $item->isAvailable && ! $item->upcharge->isZero() ? ' +'.$money->format($item->upcharge) : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            @if ($choice !== null && $choice->groups !== [])
                                <div class="mt-3 space-y-4 border-l-2 border-line pl-4" wire:key="options-{{ $slot->id }}-{{ $pick }}-{{ $choice->id }}">
                                    @if ($slot->quantity > 1)
                                        <p class="text-sm font-medium text-muted">For number {{ $pick + 1 }}: {{ $choice->productName }}</p>
                                    @endif
                                    @foreach ($choice->groups as $group)
                                        <x-customization::option-group wire:key="group-{{ $slot->id }}-{{ $pick }}-{{ $group->optionGroupId }}" :group="$group" :picked="$options[$slot->id][$pick][$group->optionGroupId]"
                                            :size-tier-id="$choice->sizeTierId" :path="$slot->id.'.'.$pick.'.'.$group->optionGroupId" />
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endfor

                    @if ($hasProblem)
                        <p id="slot-problem-{{ $slot->id }}" class="mt-2 text-sm font-medium text-amber-800" role="status">{{ $quote->problem }}</p>
                    @endif
                </fieldset>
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
                    @if ($quote->combo !== null)
                        <p class="font-display text-2xl font-bold text-ink">@money($quote->combo->lineTotal)</p>
                        @if ($quantity > 1)
                            <p class="text-sm text-muted">@money($quote->combo->unitPrice) each</p>
                        @endif
                    @else
                        <p class="font-display text-2xl font-bold text-ink"><span class="text-sm font-normal text-muted">From</span> @money($configuration->bundlePrice)</p>
                    @endif
                </div>

                @if ($quote->problem !== null && $quote->slotId === null)
                    <x-alert type="warning" class="w-full">{{ $quote->problem }}</x-alert>
                @endif

                {{-- When the choice itself is refused, $quote says so already. --}}
                @if ($cartProblem !== null && $quote->problem === null)
                    <x-alert type="error" class="w-full">{{ $cartProblem }}</x-alert>
                @endif

                <x-button size="lg" class="w-full" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" :disabled="$quote->combo === null">Add to cart</x-button>
            </div>
        </div>
    @endif
</div>
