<x-layouts.admin :title="'Edit '.$product->name">
    <x-admin.page-header :title="'Edit '.$product->name" :breadcrumbs="[['label' => 'Admin', 'url' => route('admin.dashboard')], ['label' => 'Products', 'url' => route('admin.products.index')], ['label' => 'Edit']]">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.products.duplicate', $product->id) }}">
                @csrf
                <x-button type="submit" variant="outline">Duplicate</x-button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>

    {{-- Images first: they are saved at once by the Livewire component, without the Save button below. --}}
    <x-admin.form-section title="Images" description="Changes here are saved at once. Drag to reorder; the main image is shown on the product card.">
        <div class="sm:col-span-2">
            <livewire:catalog.admin.product-images :product-id="$product->id" />
        </div>
    </x-admin.form-section>

    {{-- A combo has slots. Everything else can have options, which come from the Customization module. --}}
    @if ($product->type->value === 'combo')
        <x-admin.form-section title="Combo" description="What the customer picks. Each slot asks for a number of items from its list of choices. Changes here are saved at once. Drag to change the order on the combo page.">
            <div class="sm:col-span-2">
                <livewire:catalog.admin.combo-slots :combo-id="$product->id" />
            </div>
        </x-admin.form-section>
    @else
        <x-admin.form-section title="Options" description="Crusts, toppings, dips and other choices for this product. Changes here are saved at once. Drag to change the order on the product page.">
            <div class="sm:col-span-2">
                <livewire:customization.admin.product-options :product-id="$product->id" />
            </div>
        </x-admin.form-section>
    @endif

    <form method="POST" action="{{ route('admin.products.update', $product->id) }}" novalidate>
        @csrf
        @method('PUT')
        @include('catalog::admin.products._form', ['product' => $product, 'type' => $product->type])
        <x-admin.save-bar :cancel="route('admin.products.index')" label="Save changes" />
    </form>
</x-layouts.admin>
