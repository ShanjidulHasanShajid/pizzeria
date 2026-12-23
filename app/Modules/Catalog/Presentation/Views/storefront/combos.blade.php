{{-- $title, $intro: texts of the page. $combos: list<ProductCard>. --}}
<x-layouts.storefront :title="$title" :description="$intro">
    <div class="page-container py-8">
        <x-breadcrumbs :items="[['label' => 'Home', 'url' => route('home')], ['label' => $title]]" />
        <h1 class="mt-4 font-display text-3xl font-bold md:text-4xl">{{ $title }}</h1>
        <p class="mt-2 max-w-2xl text-muted">{{ $intro }}</p>

        @if ($combos === [])
            <x-empty-state class="mt-6" title="Nothing here yet" message="We are preparing something. Have a look at the rest of the menu." icon="shopping-bag">
                <x-slot:action>
                    <x-link-button :href="route('menu.index')">Browse the menu</x-link-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($combos as $combo)
                    <li><x-storefront.product-card :product="$combo" /></li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts.storefront>
