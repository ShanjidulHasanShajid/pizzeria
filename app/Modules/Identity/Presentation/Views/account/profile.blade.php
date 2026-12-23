{{-- $user: UserListItem. $canDelete: only customers delete their own account. --}}
@php($card = 'max-w-xl rounded-card border border-line bg-white p-4 md:p-6')
<x-layouts.account title="Profile" heading="Profile">
    <div class="space-y-6">
        <section class="{{ $card }}" aria-labelledby="profile-details">
            <h2 id="profile-details" class="font-display text-xl font-bold">Your details</h2>
            <form method="POST" action="{{ route('account.profile.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <x-form.input name="name" label="Full name" :value="$user->name" :required="true" maxlength="255" autocomplete="name" />
                <x-form.input name="phone" type="tel" label="Mobile number" :value="$user->phone" :required="true" autocomplete="tel" help="For example 01712345678." />
                <x-form.input name="email" type="email" label="Email" :value="$user->email" :required="true" autocomplete="email" />
                <x-form.input name="email_password" type="password" label="Password" autocomplete="current-password" help="Only needed when you change your email." />
                <x-button type="submit">Save</x-button>
            </form>
        </section>

        <section class="{{ $card }}" aria-labelledby="profile-password">
            <h2 id="profile-password" class="font-display text-xl font-bold">Change password</h2>
            <form method="POST" action="{{ route('account.profile.password') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <x-form.input name="current_password" type="password" label="Current password" :required="true" autocomplete="current-password" />
                <x-form.input name="password" type="password" label="New password" :required="true" autocomplete="new-password" help="At least 8 characters, with letters and numbers." />
                <x-form.input name="password_confirmation" type="password" label="Confirm new password" :required="true" autocomplete="new-password" />
                <x-button type="submit">Change password</x-button>
            </form>
        </section>

        @if ($canDelete)
            <section class="{{ $card }}" aria-labelledby="profile-delete">
                <h2 id="profile-delete" class="font-display text-xl font-bold">Delete account</h2>
                <p class="mt-2 text-sm text-muted">
                    We remove your name, email, phone number and saved addresses from your account. This cannot be undone.
                    Orders you have placed are kept with the details you gave for them, because we need them for our accounts.
                </p>
                <form method="POST" action="{{ route('account.profile.destroy') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('DELETE')
                    <x-form.input name="delete_password" type="password" label="Password" :required="true" autocomplete="current-password" />
                    <x-button type="submit" variant="danger">Delete my account</x-button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.account>
