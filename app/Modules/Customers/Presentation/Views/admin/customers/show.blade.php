{{-- $customer: UserListItem. $addresses: list of AddressView. $orders: paginator of AdminOrderRow. --}}
@php($card = 'rounded-card border border-line bg-white p-4 shadow-card md:p-6')
<x-layouts.admin :title="$customer->name">
    <x-admin.page-header :title="$customer->name" :breadcrumbs="[['label' => 'Admin', 'url' => route('admin.dashboard')], ['label' => 'Customers', 'url' => route('admin.customers.index')], ['label' => $customer->name]]">
        @unless ($customer->isDeleted)
            <x-slot:actions>
                <form method="POST" action="{{ route($customer->isBlocked ? 'admin.customers.unblock' : 'admin.customers.block', $customer->id) }}">
                    @csrf
                    <x-button type="submit" variant="outline">{{ $customer->isBlocked ? 'Unblock' : 'Block' }}</x-button>
                </form>
            </x-slot:actions>
        @endunless
    </x-admin.page-header>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:order-2">
            <section class="{{ $card }}" aria-labelledby="customer-contact">
                <div class="flex items-center justify-between gap-4">
                    <h2 id="customer-contact" class="text-lg font-semibold">Contact</h2>
                    @if ($customer->isDeleted)
                        <x-badge variant="soldout">Deleted</x-badge>
                    @elseif ($customer->isBlocked)
                        <x-badge variant="cancelled">Blocked</x-badge>
                    @else
                        <x-badge variant="veg">Active</x-badge>
                    @endif
                </div>
                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-muted">Phone</dt>
                        <dd class="font-medium">{{ $customer->phone ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Email</dt>
                        <dd class="break-all font-medium">{{ $customer->isDeleted ? '-' : $customer->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Joined</dt>
                        <dd class="font-medium">{{ $customer->createdAt->format('d M Y') }}</dd>
                    </div>
                </dl>
            </section>

            <section class="{{ $card }}" aria-labelledby="customer-addresses">
                <h2 id="customer-addresses" class="text-lg font-semibold">Addresses</h2>
                @if ($addresses === [])
                    <p class="mt-3 text-sm text-muted">No saved addresses.</p>
                @else
                    <ul class="mt-3 divide-y divide-line text-sm">
                        @foreach ($addresses as $address)
                            <li class="py-3 first:pt-0 last:pb-0"><x-customers::address :address="$address" /></li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="min-w-0 lg:order-1 lg:col-span-2" aria-labelledby="customer-orders">
            <h2 id="customer-orders" class="mb-3 text-lg font-semibold">Orders ({{ $orders->total() }})</h2>
            <x-ordering::admin-customer-orders :orders="$orders->items()" />
            <div class="mt-4">{{ $orders->links() }}</div>
        </section>
    </div>
</x-layouts.admin>
