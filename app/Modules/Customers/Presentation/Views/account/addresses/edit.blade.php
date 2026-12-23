<x-layouts.account title="Edit address" heading="Edit address">
    <form method="POST" action="{{ route('account.addresses.update', $address->id) }}" class="max-w-xl space-y-4 rounded-card border border-line bg-white p-4 md:p-6">
        @csrf
        @method('PUT')
        @include('customers::account.addresses._form')
    </form>
</x-layouts.account>
