{{-- $order, $steps, $wantedTime: see components/order-details. --}}
<x-layouts.account :title="$order->number" :heading="'Order '.$order->number">
    <form method="POST" action="{{ route('account.orders.reorder', $order->number) }}" class="mb-6 flex flex-wrap items-center gap-3">
        @csrf
        <x-button type="submit">Order again</x-button>
        <p class="text-sm text-muted">Puts these items into your cart, at the prices of today.</p>
    </form>
    <x-ordering::order-details :order="$order" :steps="$steps" :wanted-time="$wantedTime" />
</x-layouts.account>
