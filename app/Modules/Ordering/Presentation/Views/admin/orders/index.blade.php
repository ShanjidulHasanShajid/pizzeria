{{-- $query: filters from the address. $page: int. $types, $paymentStatuses, $branches: value => label. --}}
<x-layouts.admin title="Orders">
    <x-admin.page-header title="Orders" :breadcrumbs="[['label' => 'Admin', 'url' => route('admin.dashboard')], ['label' => 'Orders']]" />

    {{-- Outside the component, so loading the list again never touches what somebody is typing. --}}
    <x-admin.filter-bar :current="$query['status'] ?? 'all'" placeholder="Order number or phone...">
        <div class="w-36">
            <x-form.select name="type" id="filter-type" label="Type" :options="$types" placeholder="All types" :value="$query['type'] ?? null" />
        </div>
        <div class="w-36">
            <x-form.select name="payment" id="filter-payment" label="Payment" :options="$paymentStatuses" placeholder="All" :value="$query['payment'] ?? null" />
        </div>
        <div class="w-44">
            <x-form.select name="location" id="filter-location" label="Branch" :options="$branches" placeholder="All branches" :value="$query['location'] ?? null" />
        </div>
        <div class="w-40">
            <x-form.input name="from" id="filter-from" type="date" label="Ordered from" :value="$query['from'] ?? null" />
        </div>
        <div class="w-40">
            <x-form.input name="to" id="filter-to" type="date" label="Ordered to" :value="$query['to'] ?? null" />
        </div>
    </x-admin.filter-bar>

    <div class="mt-4">
        <livewire:ordering.admin.order-list :query="$query" :page="$page" />
    </div>
</x-layouts.admin>
