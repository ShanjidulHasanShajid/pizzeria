<x-layouts.storefront title="Checkout" :noindex="true">
    <div class="page-container py-8">
        <x-breadcrumbs :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Cart', 'url' => route('cart.show')], ['label' => 'Checkout']]" />
        <h1 class="mt-4 font-display text-3xl font-bold md:text-4xl">Checkout</h1>

        <div class="mt-6">
            <livewire:ordering.checkout-page />
        </div>
    </div>
</x-layouts.storefront>
