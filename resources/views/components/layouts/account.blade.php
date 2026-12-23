{{-- The pages of a customer: the storefront layout with the menu of the account. --}}
@props(['title', 'heading'])
@php
    $links = [
        ['label' => 'Dashboard', 'route' => 'account.dashboard', 'active' => 'account.dashboard'],
        ['label' => 'Orders', 'route' => 'account.orders.index', 'active' => 'account.orders.*'],
        ['label' => 'Addresses', 'route' => 'account.addresses.index', 'active' => 'account.addresses.*'],
        ['label' => 'My pizzas', 'route' => 'account.pizzas.index', 'active' => 'account.pizzas.*'],
        ['label' => 'Profile', 'route' => 'account.profile.edit', 'active' => 'account.profile.*'],
    ];
    $crumbs = [['label' => 'Home', 'url' => route('home')]];
    $crumbs = request()->routeIs('account.dashboard')
        ? [...$crumbs, ['label' => 'My account']]
        : [...$crumbs, ['label' => 'My account', 'url' => route('account.dashboard')], ['label' => $title]];
    $item = 'block w-full whitespace-nowrap rounded-btn px-3 py-2 text-left text-sm font-medium';
@endphp
<x-layouts.storefront :title="$title" :noindex="true">
    <div class="page-container py-8">
        <x-breadcrumbs :items="$crumbs" />
        <div class="mt-4 grid items-start gap-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-8">
            <nav aria-label="My account" class="overflow-x-auto rounded-card border border-line bg-white p-2">
                <ul class="flex gap-1 lg:flex-col">
                    @foreach ($links as $link)
                        @php($isActive = request()->routeIs($link['active']))
                        <li>
                            <a href="{{ route($link['route']) }}" @if ($isActive) aria-current="page" @endif
                                class="{{ $item }} {{ $isActive ? 'bg-brand-50 text-brand-700' : 'hover:bg-brand-50' }}">{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="{{ $item }} text-muted hover:bg-brand-50">Sign out</button>
                        </form>
                    </li>
                </ul>
            </nav>
            <div class="min-w-0">
                <h1 class="font-display text-3xl font-bold md:text-4xl">{{ $heading }}</h1>
                <div class="mt-6">{{ $slot }}</div>
            </div>
        </div>
    </div>
</x-layouts.storefront>
