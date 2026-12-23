<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Controllers\Account;

use App\Modules\Identity\Application\DTOs\ChangePasswordData;
use App\Modules\Identity\Application\DTOs\UpdateUserData;
use App\Modules\Identity\Application\Queries\UserQueries;
use App\Modules\Identity\Application\UseCases\ChangePassword;
use App\Modules\Identity\Application\UseCases\DeleteAccount;
use App\Modules\Identity\Application\UseCases\UpdateUser;
use App\Modules\Identity\Domain\Enums\UserRole;
use App\Modules\Identity\Domain\Exceptions\UserProtected;
use App\Modules\Identity\Presentation\Http\Requests\ChangeOwnPasswordRequest;
use App\Modules\Identity\Presentation\Http\Requests\DeleteAccountRequest;
use App\Modules\Identity\Presentation\Http\Requests\UpdateProfileRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * The own account. The id always comes from the login, never from the address or the form.
 */
final class ProfileController
{
    public function edit(UserQueries $users): View
    {
        $user = $users->find((int) Auth::id()) ?? abort(404);

        return view('identity::account.profile', [
            'user' => $user,
            'canDelete' => $user->role === UserRole::Customer,
        ]);
    }

    public function update(UpdateProfileRequest $request, UpdateUser $updateUser): RedirectResponse
    {
        $data = $request->validated();
        $updateUser->handle(new UpdateUserData(
            userId: (int) Auth::id(),
            name: (string) $data['name'],
            email: (string) $data['email'],
            phone: (string) $data['phone'],
            password: null, // has its own form
        ));

        return redirect()->route('account.profile.edit')->with('success', 'Profile saved.');
    }

    public function changePassword(ChangeOwnPasswordRequest $request, ChangePassword $changePassword): RedirectResponse
    {
        $changePassword->handle(new ChangePasswordData((int) Auth::id(), (string) $request->validated('password')));
        $request->session()->regenerate();

        return redirect()->route('account.profile.edit')->with('success', 'Password changed.');
    }

    public function destroy(DeleteAccountRequest $request, DeleteAccount $deleteAccount): RedirectResponse
    {
        try {
            $deleteAccount->handle((int) Auth::id());
        } catch (UserProtected $refused) {
            return back()->with('error', $refused->getMessage());
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Your account is deleted.');
    }
}
