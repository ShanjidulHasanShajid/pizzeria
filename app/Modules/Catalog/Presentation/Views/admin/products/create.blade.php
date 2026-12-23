{{-- $type: ProductType of the new product, standard or combo. --}}
@php($title = $type->value === 'combo' ? 'Add combo' : 'Add product')
<x-layouts.admin :title="$title">
    <x-admin.page-header :title="$title" :breadcrumbs="[['label' => 'Admin', 'url' => route('admin.dashboard')], ['label' => 'Products', 'url' => route('admin.products.index')], ['label' => 'Add']]" />

    <form method="POST" action="{{ route('admin.products.store') }}" novalidate>
        @csrf
        @include('catalog::admin.products._form', ['product' => null, 'type' => $type])
        <x-admin.save-bar :cancel="route('admin.products.index')" label="{{ $type->value === 'combo' ? 'Create combo' : 'Create product' }}" />
    </form>

    <p class="mt-6 text-sm text-muted">{{ $type->value === 'combo' ? 'Slots, choices and images are added on the next page.' : 'Images are added on the next page, after the product is created.' }}</p>
</x-layouts.admin>
