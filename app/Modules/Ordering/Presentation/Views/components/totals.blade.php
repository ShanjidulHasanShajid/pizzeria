{{-- $totals: OrderTotals. $isFeeKnown: false while no delivery zone is chosen. --}}
@props(['totals', 'isDelivery', 'isFeeKnown' => true])
<dl class="space-y-2 text-sm">
    <div class="flex justify-between gap-4">
        <dt>Subtotal</dt>
        <dd class="tabular-nums">@money($totals->subtotal)</dd>
    </div>
    @if (! $totals->discount->isZero())
        <div class="flex justify-between gap-4">
            <dt>Discount</dt>
            <dd class="tabular-nums">−@money($totals->discount)</dd>
        </div>
    @endif
    @if ($isDelivery)
        <div class="flex justify-between gap-4">
            <dt>Delivery</dt>
            <dd class="tabular-nums">
                @if (! $isFeeKnown)
                    Choose your zone
                @elseif ($totals->deliveryFee->isZero())
                    Free
                @else
                    @money($totals->deliveryFee)
                @endif
            </dd>
        </div>
    @endif
    @if (! $totals->isVatIncluded())
        <div class="flex justify-between gap-4">
            <dt>VAT</dt>
            <dd class="tabular-nums">@money($totals->vat)</dd>
        </div>
    @endif
    <div class="flex items-baseline justify-between gap-4 border-t border-line pt-2">
        <dt class="font-semibold">Total</dt>
        <dd class="font-display text-2xl font-bold tabular-nums" aria-live="polite">@money($totals->total)</dd>
    </div>
</dl>
@if ($totals->isVatIncluded())
    <p class="mt-1 text-right text-xs text-muted">(VAT and SD included)</p>
@endif
