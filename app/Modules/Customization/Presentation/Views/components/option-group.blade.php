{{--
    One option group with its rules, options and prices, in a Livewire component with the arrays $single and $multiple.
    $group: ProductOptionGroupView. $picked: list of option ids. $path: where the choice is kept, such as "5" or "12.0.5".
    $problem: what is wrong with this group, or null.
--}}
@props(['group', 'picked', 'sizeTierId', 'path', 'problem' => null])
@use('App\Modules\Customization\Presentation\Support\OptionGroupHint')
@php
    $id = str_replace('.', '-', $path);
    $isSingle = $group->maximum === 1;
    $isFull = ! $isSingle && count($picked) >= $group->maximum;
@endphp
<fieldset {{ $attributes }} @if ($problem !== null) aria-describedby="problem-{{ $id }}" @endif>
    <legend class="text-base font-semibold text-ink">{{ $group->title }}</legend>
    <p class="text-sm text-muted">{{ OptionGroupHint::for($group) }}</p>
    @if ($group->description)
        <p class="text-sm text-muted">{{ $group->description }}</p>
    @endif

    <div class="mt-2 divide-y divide-line rounded-card border border-line bg-white">
        @if ($isSingle && ! $group->isRequired)
            <label wire:key="none-{{ $id }}" class="flex cursor-pointer items-center gap-3 px-4 py-2.5 text-sm">
                <input type="radio" name="group-{{ $id }}" value="" wire:model.live="single.{{ $path }}" class="h-4 w-4 border-stone-400 text-brand-600 focus:ring-brand-600">
                <span class="flex-1 text-muted">None</span>
            </label>
        @endif
        @foreach ($group->options as $option)
            @php
                $price = $option->priceFor($sizeTierId);
                $isPicked = in_array($option->id, $picked, true);
                $isOff = ! $option->isAvailable || $price === null || ($isFull && ! $isPicked);
            @endphp
            <label wire:key="option-{{ $option->id }}" class="flex items-center gap-3 px-4 py-2.5 text-sm {{ $isOff ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}">
                @if ($isSingle)
                    <input type="radio" name="group-{{ $id }}" value="{{ $option->id }}" wire:model.live="single.{{ $path }}" @disabled($isOff) class="h-4 w-4 border-stone-400 text-brand-600 focus:ring-brand-600">
                @else
                    <input type="checkbox" value="{{ $option->id }}" wire:model.live="multiple.{{ $path }}" @disabled($isOff && ! $isPicked) class="h-4 w-4 rounded border-stone-400 text-brand-600 focus:ring-brand-600">
                @endif
                <span class="flex-1">
                    {{ $option->name }}
                    @if ($option->isVeg)
                        <x-badge variant="veg">Veg</x-badge>
                    @endif
                </span>
                <span class="text-muted">
                    @if (! $option->isAvailable)
                        Sold out
                    @elseif ($price === null)
                        Not for this size
                    @elseif ($price->isZero())
                        Free
                    @else
                        +@money($price)
                    @endif
                </span>
            </label>
        @endforeach
    </div>

    @if ($problem !== null)
        <p id="problem-{{ $id }}" class="mt-1 text-sm font-medium text-amber-800" role="status">{{ $problem }}</p>
    @endif
</fieldset>
