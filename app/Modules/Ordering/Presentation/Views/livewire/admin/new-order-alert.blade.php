{{-- keep-alive: it also asks while the staff looks at another browser tab. --}}
<div wire:poll.15s.keep-alive x-data="newOrderAlert" role="status">
    @if ($pending > 0)
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}"
            class="whitespace-nowrap rounded-full bg-brand-600 px-3 py-1 text-sm font-bold text-white hover:bg-brand-700">{{ $pending }} new {{ Str::plural('order', $pending) }}</a>
    @endif
</div>
