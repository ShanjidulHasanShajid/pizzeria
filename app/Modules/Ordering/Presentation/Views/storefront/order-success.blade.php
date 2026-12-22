{{-- $order, $steps, $wantedTime: see components/order-details. --}}
<x-layouts.storefront title="Order placed" :noindex="true">
    <div class="page-container py-8">
        <div class="rounded-card border border-accent-300 bg-accent-50 p-6 text-center">
            <x-icon name="check-circle" class="mx-auto h-12 w-12 text-accent-700" />
            <h1 class="mt-3 font-display text-3xl font-bold md:text-4xl">Thank you, {{ $order->customerName }}!</h1>
            <p class="mt-2">Your order number is</p>
            <p class="mt-1 font-display text-3xl font-bold tracking-wide">{{ $order->number }}</p>
            <p class="mx-auto mt-3 max-w-xl text-sm">
                Please write it down. With this number and your mobile number you can
                <a href="{{ route('orders.track') }}" class="font-semibold underline">track your order</a> at any time.
            </p>
        </div>

        <div class="mt-6">
            <x-ordering::order-details :order="$order" :steps="$steps" :wanted-time="$wantedTime" />
        </div>

        <div class="mt-6 text-center">
            <x-link-button :href="route('menu.index')" variant="outline">Back to the menu</x-link-button>
        </div>
    </div>
</x-layouts.storefront>
