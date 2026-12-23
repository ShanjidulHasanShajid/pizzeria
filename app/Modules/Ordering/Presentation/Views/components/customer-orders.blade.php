{{-- $orders: list of CustomerOrderRow. --}}
@props(['orders'])
@inject('labels', 'App\Modules\Ordering\Presentation\Support\CheckoutLabels')
@if ($orders === [])
    <x-empty-state title="No orders yet" message="Orders you place while you are signed in appear here." icon="shopping-bag">
        <x-slot:action>
            <x-link-button :href="route('menu.index')">Browse the menu</x-link-button>
        </x-slot:action>
    </x-empty-state>
@else
    <ul class="space-y-3">
        @foreach ($orders as $order)
            <li class="relative rounded-card border border-line bg-white p-4 text-sm hover:border-brand-300">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    {{-- after:inset-0 makes the whole card a link. --}}
                    <a href="{{ route('account.orders.show', $order->number) }}" class="font-semibold text-brand-700 after:absolute after:inset-0 hover:underline">{{ $order->number }}</a>
                    <x-ordering::status-badge :status="$order->status" :type="$order->type" />
                </div>
                <p class="mt-1 text-muted">{{ $labels->moment($order->placedAt) }}, {{ $order->type->label() }}</p>
                <div class="mt-2 flex items-baseline justify-between gap-4">
                    <p class="line-clamp-2">{{ $order->items }}</p>
                    <p class="font-semibold tabular-nums">@money($order->total)</p>
                </div>
            </li>
        @endforeach
    </ul>
@endif
