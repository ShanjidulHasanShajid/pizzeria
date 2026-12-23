{{-- $orders: paginator of AdminOrderRow. $tabs: value => label and count. $currentTab. $labels: CheckoutLabels. --}}
<div wire:poll.15s class="space-y-4">
    <nav aria-label="Orders by status" class="flex flex-wrap gap-2">
        @foreach ($tabs as $value => $tab)
            <a wire:key="tab-{{ $value }}" href="{{ route('admin.orders.index', [...$query, 'status' => $value]) }}" @if ($currentTab === $value) aria-current="true" @endif
                class="rounded-full px-3 py-1 text-sm font-medium {{ $currentTab === $value ? 'bg-ink text-white' : 'bg-white text-muted ring-1 ring-line hover:text-ink' }}">{{ $tab['label'] }} ({{ $tab['count'] }})</a>
        @endforeach
    </nav>

    <x-admin.table :columns="[['label' => 'Order'], ['label' => 'Customer'], ['label' => 'Wanted'], ['label' => 'Total'], ['label' => 'Status']]">
        @forelse ($orders as $order)
            <tr wire:key="order-{{ $order->id }}">
                <td class="px-4 py-3">
                    <a href="{{ route('admin.orders.show', $order->id) }}" class="whitespace-nowrap font-semibold text-brand-700 hover:underline">{{ $order->number }}</a>
                    <span class="block text-xs text-muted">{{ $labels->moment($order->placedAt) }}</span>
                </td>
                <td class="px-4 py-3">
                    <span class="block font-medium">{{ $order->customerName }}</span>
                    <span class="block text-xs text-muted">{{ $order->customerPhone }}</span>
                </td>
                <td class="px-4 py-3">
                    <span class="block font-medium">{{ $order->scheduledAt === null ? 'As soon as possible' : $labels->moment($order->scheduledAt) }}</span>
                    <span class="block text-xs text-muted">{{ $order->type->label() }}{{ $order->zoneName === null ? '' : ' to '.$order->zoneName }}, {{ $order->locationName }}</span>
                </td>
                <td class="px-4 py-3">
                    <x-money :amount="$order->total" />
                    <span class="block text-xs text-muted">{{ $order->paymentStatus->label() }}</span>
                </td>
                <td class="px-4 py-3"><x-ordering::status-badge :status="$order->status" :type="$order->type" /></td>
            </tr>
        @empty
            <tr wire:key="no-orders"><td colspan="5" class="px-4 py-8 text-center text-muted">No orders match your filters.</td></tr>
        @endforelse
    </x-admin.table>

    {{-- The brand view makes normal links; the one of Livewire would need WithPagination. --}}
    <div>{{ $orders->links('vendor.pagination.brand') }}</div>
</div>
