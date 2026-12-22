{{-- $order, $steps, $wantedTime: see components/order-details. --}}
<x-layouts.storefront title="Your order" :noindex="true">
    <div class="page-container py-8">
        <x-breadcrumbs :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Track your order', 'url' => route('orders.track')], ['label' => $order->number]]" />
        <h1 class="mt-4 font-display text-3xl font-bold md:text-4xl">Order {{ $order->number }}</h1>

        <div class="mt-6">
            <x-ordering::order-details :order="$order" :steps="$steps" :wanted-time="$wantedTime" />
        </div>

        <div class="mt-6">
            <x-link-button :href="route('orders.track')" variant="outline">Track another order</x-link-button>
        </div>
    </div>
</x-layouts.storefront>
