<x-layouts.storefront title="Track your order" :noindex="true">
    <div class="page-container py-8">
        <x-breadcrumbs :items="[['label' => 'Home', 'url' => route('home')], ['label' => 'Track your order']]" />
        <h1 class="mt-4 font-display text-3xl font-bold md:text-4xl">Track your order</h1>

        <form method="POST" action="{{ route('orders.track.find') }}" class="mt-6 max-w-md space-y-4 rounded-card border border-line bg-white p-4 md:p-6">
            @csrf
            <x-form.input name="number" label="Order number" :required="true" maxlength="30" autocomplete="off" help="For example PZ-7K4M2Q. You saw it after ordering." />
            <x-form.input name="phone" label="Mobile number" type="tel" :required="true" maxlength="30" autocomplete="tel" help="The number you gave with the order." />
            <x-button type="submit" class="w-full">Show my order</x-button>
        </form>
    </div>
</x-layouts.storefront>
