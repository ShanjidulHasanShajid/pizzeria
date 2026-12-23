{{-- $order: AdminOrderDetail. $labels: CheckoutLabels. --}}
@use('App\Modules\Ordering\Domain\Entities\Order')
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@use('App\Modules\Ordering\Presentation\Support\OrderActions')
@php
    $card = 'rounded-card border border-line bg-white p-4 shadow-card md:p-6';
    $type = $order->fulfilment->type;
    $isDelivery = $type === OrderType::Delivery;
@endphp
<x-layouts.admin :title="'Order '.$order->number">
    <x-admin.page-header :title="'Order '.$order->number" :breadcrumbs="[['label' => 'Admin', 'url' => route('admin.dashboard')], ['label' => 'Orders', 'url' => route('admin.orders.index')], ['label' => $order->number]]">
        <x-slot:actions>
            <x-link-button :href="route('admin.orders.kitchen-ticket', $order->id)" variant="outline" target="_blank">Kitchen ticket</x-link-button>
            <x-link-button :href="route('admin.orders.invoice', $order->id)" variant="outline">Invoice (PDF)</x-link-button>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:order-2">
            <section class="{{ $card }}" aria-labelledby="order-status">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="order-status" class="text-lg font-semibold">Status</h2>
                    <x-ordering::status-badge :status="$order->status" :type="$type" />
                </div>
                @if ($order->cancelledReason !== null)
                    <p class="mt-3 whitespace-pre-line text-sm">{{ $order->cancelledReason }}</p>
                @endif
                @if ($order->nextStatus !== null)
                    <form method="POST" action="{{ route('admin.orders.change-status', $order->id) }}" class="mt-4 space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $order->nextStatus->value }}">
                        <x-form.textarea name="note" label="Note (optional)" rows="2" maxlength="{{ Order::NOTE_MAX_LENGTH }}" help="Only the staff can read it." />
                        <x-button type="submit" class="w-full">{{ OrderActions::label($order->nextStatus, $type) }}</x-button>
                    </form>
                @endif
                @if ($order->canBeCancelled)
                    <x-button variant="danger" size="sm" class="mt-3 w-full" x-data="" x-on:click="$dispatch('open-modal', 'cancel-order')">Cancel the order</x-button>
                @endif
            </section>

            <section class="{{ $card }}" aria-labelledby="order-customer">
                <h2 id="order-customer" class="text-lg font-semibold">Customer</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-muted">Name</dt>
                        <dd class="font-medium">{{ $order->customer->name }} ({{ $order->isGuest ? 'guest' : 'has an account' }})</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Phone</dt>
                        <dd class="font-medium"><a href="tel:{{ $order->customer->phone->international() }}" class="text-brand-700 hover:underline">{{ $order->customer->phone->value() }}</a></dd>
                    </div>
                    @if ($order->customer->email !== null)
                        <div>
                            <dt class="text-muted">Email</dt>
                            <dd class="break-all font-medium">{{ $order->customer->email->value() }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            <section class="{{ $card }}" aria-labelledby="order-fulfilment">
                <h2 id="order-fulfilment" class="text-lg font-semibold">{{ $type->label() }}</h2>
                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-muted">Wanted</dt>
                        <dd class="font-medium">{{ $order->fulfilment->scheduledAt === null ? 'As soon as possible' : $labels->moment($order->fulfilment->scheduledAt) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Branch</dt>
                        <dd class="font-medium">{{ $order->fulfilment->locationName }}</dd>
                    </div>
                    @if ($isDelivery)
                        <div>
                            <dt class="text-muted">Address</dt>
                            <dd class="whitespace-pre-line font-medium">{{ $order->fulfilment->address }}</dd>
                            <dd class="font-medium">{{ $order->fulfilment->zoneName }}</dd>
                        </div>
                    @endif
                    @if ($order->fulfilment->notes !== null)
                        <div>
                            <dt class="text-muted">Notes of the customer</dt>
                            <dd class="whitespace-pre-line font-medium">{{ $order->fulfilment->notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            @if ($order->gift !== null)
                <section class="{{ $card }}" aria-labelledby="order-gift">
                    <h2 id="order-gift" class="text-lg font-semibold">Gift</h2>
                    <dl class="mt-3 space-y-3 text-sm">
                        <div>
                            <dt class="text-muted">For</dt>
                            <dd class="font-medium">{{ $order->gift->recipientName }}, {{ $order->gift->recipientPhone->value() }}</dd>
                        </div>
                        @if ($order->gift->message !== null)
                            <div>
                                <dt class="text-muted">Message</dt>
                                <dd class="whitespace-pre-line font-medium">{{ $order->gift->message }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>
            @endif
        </div>

        <div class="space-y-6 lg:col-span-2">
            <section class="{{ $card }}" aria-labelledby="order-items">
                <h2 id="order-items" class="text-lg font-semibold">Items</h2>
                <ul class="mt-3 divide-y divide-line text-sm">
                    @foreach ($order->lines as $line)
                        <li class="py-3">
                            <div class="flex justify-between gap-4">
                                <span class="font-medium">{{ $line->quantity }} × {{ $line->productName }}{{ $line->variantLabel === '' ? '' : ', '.$line->variantLabel }}</span>
                                <span class="text-right tabular-nums">
                                    @money($line->lineTotal)
                                    @if ($line->quantity > 1)
                                        <span class="block text-xs text-muted">@money($line->unitPrice) each</span>
                                    @endif
                                </span>
                            </div>
                            @if ($line->options !== [])
                                <ul class="mt-1 text-muted">
                                    @foreach ($line->options as $option)
                                        <li>{{ $option->groupTitle }}: {{ $option->name }}@if (! $option->price->isZero()) (+@money($option->price))@endif</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($line->comboItems !== [])
                                <ul class="mt-1 space-y-1 text-muted" aria-label="In this combo">
                                    @foreach ($line->comboItems as $item)
                                        <li>
                                            {{ $item->slotName }}: <span class="font-medium text-ink">{{ $item->quantity }} × {{ $item->productName }}, {{ $item->variantLabel }}</span>@if (! $item->upcharge->isZero()) (+@money($item->upcharge){{ $item->quantity > 1 ? ' each' : '' }})@endif
                                            @foreach ($item->options as $option)
                                                <span class="block pl-4">{{ $option->groupTitle }}: {{ $option->name }}@if (! $option->price->isZero()) (+@money($option->price))@endif</span>
                                            @endforeach
                                        </li>
                                    @endforeach
                                </ul>
                                @if ($line->quantity > 1)
                                    <p class="mt-1 text-xs text-muted">This is one combo. The order has {{ $line->quantity }} of them.</p>
                                @endif
                            @endif
                            @if ($line->note !== null)
                                <p class="mt-1 whitespace-pre-line font-medium">Note: {{ $line->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="ml-auto mt-3 max-w-xs border-t border-line pt-3">
                    <x-ordering::totals :totals="$order->totals" :is-delivery="$isDelivery" />
                    <p class="mt-2 text-right text-sm text-muted">{{ $order->paymentMethod->label($type) }}, {{ strtolower($order->paymentStatus->label()) }}</p>
                </div>
            </section>

            <section class="{{ $card }}" aria-labelledby="order-history">
                <h2 id="order-history" class="text-lg font-semibold">History</h2>
                <ol class="mt-3 space-y-4 text-sm">
                    @foreach ($order->history as $change)
                        <li>
                            <span class="font-medium">{{ $change->status->label($type) }}</span>
                            <span class="block text-muted">{{ $labels->moment($change->at) }}, {{ $change->by }}</span>
                            @if ($change->note !== null)
                                <span class="block whitespace-pre-line">{{ $change->note }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    @if ($order->canBeCancelled)
        <x-modal name="cancel-order" :title="'Cancel order '.$order->number.'?'">
            <p class="text-sm text-muted">This cannot be undone.</p>
            <form method="POST" action="{{ route('admin.orders.cancel', $order->id) }}" class="mt-4 space-y-6">
                @csrf
                @method('PATCH')
                <x-form.textarea name="reason" label="Reason" rows="3" :required="true" maxlength="{{ Order::REASON_MAX_LENGTH }}" help="The customer can read this on the tracking page." />
                <div class="flex justify-end gap-3">
                    <x-button variant="outline" x-on:click="$dispatch('close-modal')">Keep the order</x-button>
                    <x-button type="submit" variant="danger">Cancel the order</x-button>
                </div>
            </form>
        </x-modal>
        @error('reason')
            {{-- The dialog is closed after a reload, and the message is inside it. --}}
            <div x-data x-init="$nextTick(() => $dispatch('open-modal', 'cancel-order'))"></div>
        @enderror
    @endif
</x-layouts.admin>
