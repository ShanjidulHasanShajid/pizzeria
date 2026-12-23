{{-- $dashboard: Dashboard. $dashboard->sales is null for staff. --}}
@use('App\Modules\Ordering\Application\DTOs\DaySales')
@use('App\Modules\Ordering\Domain\Enums\OrderStatus')
@use('App\Modules\Ordering\Domain\Enums\OrderType')
@php
    $soldOutCount = count($dashboard->soldOutProducts) + count($dashboard->soldOutOptions);
    $sales = $dashboard->sales;
    // Poisha: the script makes the text for the reader.
    $points = array_map(fn (DaySales $day): array => ['label' => $day->day->format('D j M'), 'orders' => $day->orders, 'sales' => $day->sales->poisha()], $sales->week ?? []);
    $openStatuses = array_filter(OrderStatus::cases(), fn (OrderStatus $status): bool => ! $status->isFinal());
@endphp
<x-layouts.admin title="Dashboard">
    <x-admin.page-header title="Dashboard" :breadcrumbs="[['label' => 'Admin']]" />

    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-card>
            <dt class="text-sm text-muted">Orders today</dt>
            <dd class="mt-1 text-3xl font-bold">{{ $dashboard->ordersToday }}</dd>
        </x-card>
        @if ($sales !== null)
            <x-card>
                <dt class="text-sm text-muted">Sales today</dt>
                <dd class="mt-1 text-3xl font-bold">@money($sales->today->sales)</dd>
            </x-card>
        @endif
        <x-card>
            <dt class="text-sm text-muted">Waiting for confirmation</dt>
            <dd class="mt-1 text-3xl font-bold">{{ $dashboard->ordersByStatus[OrderStatus::Pending->value] }}</dd>
        </x-card>
        <x-card>
            <dt class="text-sm text-muted">Sold out</dt>
            <dd class="mt-1 text-3xl font-bold">{{ $soldOutCount }}</dd>
        </x-card>
    </dl>
    <p class="mt-2 text-sm text-muted">@if ($sales !== null)Sales are the totals of all orders of a day, paid or not. @endif Cancelled orders are not counted.</p>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-3">
        @if ($sales !== null)
            <x-card class="lg:col-span-2">
                <h2 class="text-lg font-semibold">Sales of the last 7 days</h2>
                <div class="relative mt-4 h-64">
                    <canvas data-sales-chart="{{ json_encode($points) }}" role="img" aria-label="Bar chart of the sales of the last 7 days. The numbers are in the table below."></canvas>
                </div>
                <details class="mt-4 text-sm">
                    <summary class="cursor-pointer font-medium text-brand-700">Show the numbers</summary>
                    <table class="mt-2 w-full">
                        <thead class="text-left text-muted">
                            <tr><th scope="col" class="py-1 font-medium">Day</th><th scope="col" class="py-1 text-right font-medium">Orders</th><th scope="col" class="py-1 text-right font-medium">Sales</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line tabular-nums">
                            @foreach ($sales->week as $day)
                                <tr><td class="py-1">{{ $day->day->format('D j M') }}</td><td class="py-1 text-right">{{ $day->orders }}</td><td class="py-1 text-right">@money($day->sales)</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            </x-card>
        @endif

        <x-card>
            <h2 class="text-lg font-semibold">Open orders</h2>
            <ul class="mt-3 divide-y divide-line text-sm">
                @foreach ($openStatuses as $status)
                    <li>
                        <a href="{{ route('admin.orders.index', ['status' => $status->value]) }}" class="flex items-center justify-between gap-4 py-2 hover:underline">
                            <x-ordering::status-badge :status="$status" :type="OrderType::Delivery" />
                            <span class="font-semibold tabular-nums">{{ $dashboard->ordersByStatus[$status->value] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </x-card>

        @if ($sales !== null)
            @foreach (['Best sellers, 7 days' => $sales->bestSellersWeek, 'Best sellers, 30 days' => $sales->bestSellersMonth] as $title => $products)
                <x-card>
                    <h2 class="text-lg font-semibold">{{ $title }}</h2>
                    @if ($products === [])
                        <p class="mt-3 text-sm text-muted">Nothing sold yet.</p>
                    @else
                        <ol class="mt-3 divide-y divide-line text-sm">
                            @foreach ($products as $product)
                                <li class="flex justify-between gap-4 py-2">
                                    <span>{{ $product->productName }}</span>
                                    <span class="font-semibold tabular-nums">{{ $product->quantity }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </x-card>
            @endforeach
        @endif

        <x-card>
            <h2 class="text-lg font-semibold">Sold out</h2>
            @if ($soldOutCount === 0)
                <p class="mt-3 text-sm text-muted">Everything is available.</p>
            @endif
            @if ($dashboard->soldOutProducts !== [])
                <h3 class="mt-3 text-sm font-medium text-muted">Products</h3>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach ($dashboard->soldOutProducts as $name)
                        <li>{{ $name }}</li>
                    @endforeach
                </ul>
                @can('manage-catalog')
                    <a href="{{ route('admin.products.index', ['status' => 'sold_out']) }}" class="mt-2 inline-block text-sm font-medium text-brand-700 hover:underline">Change products</a>
                @endcan
            @endif
            @if ($dashboard->soldOutOptions !== [])
                <h3 class="mt-3 text-sm font-medium text-muted">Options</h3>
                <ul class="mt-1 space-y-1 text-sm">
                    @foreach ($dashboard->soldOutOptions as $name)
                        <li>{{ $name }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('admin.option-availability.index') }}" class="mt-2 inline-block text-sm font-medium text-brand-700 hover:underline">Change options</a>
            @endif
        </x-card>
    </div>
</x-layouts.admin>
