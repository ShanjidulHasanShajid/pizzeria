<x-layouts.account title="Add an address" heading="Add an address">
    <form method="POST" action="{{ route('account.addresses.store') }}" class="max-w-xl space-y-4 rounded-card border border-line bg-white p-4 md:p-6">
        @csrf
        @include('customers::account.addresses._form', ['address' => null])
    </form>
</x-layouts.account>
