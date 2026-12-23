{{-- $status: OrderStatus. $type: OrderType. --}}
@props(['status', 'type'])
@use('App\Modules\Ordering\Domain\Enums\OrderStatus')
@php
    $variant = match ($status) {
        OrderStatus::OutForDelivery, OrderStatus::ReadyForPickup => 'ready',
        default => $status->value,
    };
@endphp
<x-badge :variant="$variant" {{ $attributes }}>{{ $status->label($type) }}</x-badge>
