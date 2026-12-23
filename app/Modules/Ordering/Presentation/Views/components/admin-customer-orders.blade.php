{{-- $orders: list of AdminOrderRow, all of one customer. --}}
@props(['orders'])
@inject('labels', 'App\Modules\Ordering\Presentation\Support\CheckoutLabels')
<x-admin.table :columns="[['label' => 'Order'], ['label' => 'Type'], ['label' => 'Total'], ['label' => 'Status']]">
    @forelse ($orders as $order)
        <tr>
            <td class="px-4 py-3">
                <a href="{{ route('admin.orders.show', $order->id) }}" class="whitespace-nowrap font-semibold text-brand-700 hover:underline">{{ $order->number }}</a>
                <span class="block text-xs text-muted">{{ $labels->moment($order->placedAt) }}</span>
            </td>
            <td class="px-4 py-3">{{ $order->type->label() }}{{ $order->zoneName === null ? '' : ' to '.$order->zoneName }}</td>
            <td class="px-4 py-3">
                <x-money :amount="$order->total" />
                <span class="block text-xs text-muted">{{ $order->paymentStatus->label() }}</span>
            </td>
            <td class="px-4 py-3"><x-ordering::status-badge :status="$order->status" :type="$order->type" /></td>
        </tr>
    @empty
        <tr><td colspan="4" class="px-4 py-8 text-center text-muted">No orders yet.</td></tr>
    @endforelse
</x-admin.table>
