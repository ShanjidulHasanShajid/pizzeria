{{-- $orders: list of CustomerOrderRow, the newest. $address: AddressView or null. --}}
<x-layouts.account title="My account" :heading="'Hello, '.auth()->user()->name">
    <section aria-labelledby="recent-orders">
        <div class="flex items-baseline justify-between gap-4">
            <h2 id="recent-orders" class="font-display text-xl font-bold">Your last orders</h2>
            @if ($orders !== [])
                <a href="{{ route('account.orders.index') }}" class="text-sm font-medium text-brand-700 hover:underline">All orders</a>
            @endif
        </div>
        <div class="mt-4">
            <x-ordering::customer-orders :orders="$orders" />
        </div>
    </section>

    <section class="mt-8" aria-labelledby="default-address">
        <div class="flex items-baseline justify-between gap-4">
            <h2 id="default-address" class="font-display text-xl font-bold">Default address</h2>
            <a href="{{ route('account.addresses.index') }}" class="text-sm font-medium text-brand-700 hover:underline">All addresses</a>
        </div>
        <x-card class="mt-4 text-sm">
            @if ($address === null)
                <p class="text-muted">You have not saved an address yet.</p>
                <x-link-button :href="route('account.addresses.create')" variant="outline" size="sm" class="mt-3">Add an address</x-link-button>
            @else
                <x-customers::address :address="$address" />
            @endif
        </x-card>
    </section>
</x-layouts.account>
