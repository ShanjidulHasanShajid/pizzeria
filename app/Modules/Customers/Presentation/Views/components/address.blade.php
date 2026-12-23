{{-- $address: AddressView. --}}
@props(['address'])
<p class="font-semibold">
    {{ $address->label }}
    @if ($address->isDefault)
        <x-badge variant="veg" class="ml-1">Default</x-badge>
    @endif
</p>
<p class="mt-1 whitespace-pre-line">{{ $address->address }}</p>
@if ($address->area !== '')
    <p>{{ $address->area }}</p>
@endif
<p class="text-muted">{{ $address->zoneName === null ? 'No delivery zone chosen' : 'Delivery zone: '.$address->zoneName }}</p>
