{{-- $order: TrackedOrder. $steps: from OrderTimeline. $wantedTime: "As soon as possible" or "Today, 6:30 PM". --}}
@props(['order', 'steps', 'wantedTime'])
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@php
    $card = 'rounded-card border border-line bg-white p-4 md:p-6';
    $isDelivery = $order->type === OrderType::Delivery;
@endphp
<div class="grid items-start gap-6 lg:grid-cols-3">
    <section class="{{ $card }}" aria-labelledby="order-status">
        <h2 id="order-status" class="font-display text-xl font-bold">Status</h2>
        <x-ordering::status-timeline :steps="$steps" class="mt-4" />
        @if ($order->cancelledReason !== null)
            <x-alert type="warning" class="mt-4">Why it was cancelled: {{ $order->cancelledReason }}</x-alert>
        @endif
    </section>

    <section class="{{ $card }}" aria-labelledby="order-how">
        <h2 id="order-how" class="font-display text-xl font-bold">{{ $order->type->label() }}</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div>
                <dt class="text-muted">Time</dt>
                <dd class="font-medium">{{ $wantedTime }}</dd>
            </div>
            @if ($isDelivery)
                <div>
                    <dt class="text-muted">Address</dt>
                    <dd class="whitespace-pre-line font-medium">{{ $order->address }}</dd>
                    <dd class="font-medium">{{ $order->zoneName }}</dd>
                </div>
            @else
                <div>
                    <dt class="text-muted">Pick up at</dt>
                    <dd class="font-medium">{{ $order->locationName }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-muted">Payment</dt>
                <dd class="font-medium">{{ $order->paymentMethod->label($order->type) }} ({{ strtolower($order->paymentStatus->label()) }})</dd>
            </div>
            @if ($order->gift !== null)
                <div>
                    <dt class="text-muted">Gift for</dt>
                    <dd class="font-medium">{{ $order->gift->recipientName }}</dd>
                    @if ($order->gift->message !== null)
                        <dd class="whitespace-pre-line font-medium">{{ $order->gift->message }}</dd>
                    @endif
                </div>
            @endif
            @if ($order->notes !== null)
                <div>
                    <dt class="text-muted">Your notes</dt>
                    <dd class="whitespace-pre-line font-medium">{{ $order->notes }}</dd>
                </div>
            @endif
        </dl>
    </section>

    <section class="{{ $card }}" aria-labelledby="order-items">
        <h2 id="order-items" class="font-display text-xl font-bold">Your order</h2>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach ($order->lines as $line)
                <li>
                    <div class="flex justify-between gap-4">
                        <span class="font-medium">{{ $line->quantity }} × {{ $line->productName }}</span>
                        <span class="tabular-nums">@money($line->lineTotal)</span>
                    </div>
                    @if ($line->comboItems !== [])
                        <x-ordering::combo-items :items="$line->comboItems" />
                    @else
                        <p class="text-muted">{{ implode(', ', [$line->variantLabel, ...$line->options]) }}</p>
                    @endif
                    @if ($line->note !== null)
                        <p class="whitespace-pre-line text-muted">Note: {{ $line->note }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
        <div class="mt-4 border-t border-line pt-4">
            <x-ordering::totals :totals="$order->totals" :is-delivery="$isDelivery" />
        </div>
    </section>
</div>
