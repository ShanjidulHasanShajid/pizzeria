{{-- What is in a combo, for customers. $items: list of texts such as "2 × Margherita, Large (Crust: Thin)". --}}
@props(['items'])
<ul {{ $attributes->class('text-muted') }} aria-label="In this combo">
    @foreach ($items as $item)
        <li>{{ $item }}</li>
    @endforeach
</ul>
