{{-- $orders: paginator of CustomerOrderRow. --}}
<x-layouts.account title="Orders" heading="Your orders">
    <x-ordering::customer-orders :orders="$orders->items()" />
    <div class="mt-6">{{ $orders->links() }}</div>
</x-layouts.account>
