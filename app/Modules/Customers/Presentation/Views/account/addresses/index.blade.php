{{-- $addresses: list of AddressView, the default one first. --}}
<x-layouts.account title="Addresses" heading="Addresses">
    @if ($addresses === [])
        <x-empty-state title="No addresses yet" message="Save the places you order to most." icon="map-pin">
            <x-slot:action>
                <x-link-button :href="route('account.addresses.create')">Add an address</x-link-button>
            </x-slot:action>
        </x-empty-state>
    @else
        <x-link-button :href="route('account.addresses.create')">Add an address</x-link-button>
        <ul class="mt-6 grid gap-4 md:grid-cols-2">
            @foreach ($addresses as $address)
                <li>
                    <x-card class="flex h-full flex-col justify-between text-sm">
                        <div><x-customers::address :address="$address" /></div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <x-link-button :href="route('account.addresses.edit', $address->id)" variant="outline" size="sm" aria-label="Edit {{ $address->label }}">Edit</x-link-button>
                            @unless ($address->isDefault)
                                <form method="POST" action="{{ route('account.addresses.default', $address->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button type="submit" variant="outline" size="sm" aria-label="Make {{ $address->label }} the default">Make default</x-button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('account.addresses.destroy', $address->id) }}" x-data x-on:submit="if (! confirm('Delete this address?')) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" variant="outline" size="sm" aria-label="Delete {{ $address->label }}">Delete</x-button>
                            </form>
                        </div>
                    </x-card>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.account>
