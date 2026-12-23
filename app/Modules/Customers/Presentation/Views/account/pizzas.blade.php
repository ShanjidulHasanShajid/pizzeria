<x-layouts.account title="My pizzas" heading="My pizzas">
    <x-empty-state title="No saved pizzas yet" message="Soon you can build your own pizza, save it here and order it again." icon="fire">
        <x-slot:action>
            <x-link-button :href="route('menu.index')">Browse the menu</x-link-button>
        </x-slot:action>
    </x-empty-state>
</x-layouts.account>
