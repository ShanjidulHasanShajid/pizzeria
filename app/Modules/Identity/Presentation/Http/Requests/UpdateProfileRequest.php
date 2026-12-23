<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Requests;

use App\Modules\Identity\Presentation\Http\Requests\Concerns\NormalizesContactFields;
use App\Modules\Shared\Presentation\Rules\BangladeshPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Name, email and phone of the own account. A new email needs the password: whoever controls the
 * email can reset the password, so an open browser must not be enough to take the account.
 */
final class UpdateProfileRequest extends FormRequest
{
    use NormalizesContactFields;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeContactFields();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $userId = (int) Auth::id();
        $isNewEmail = $this->input('email') !== $this->user()?->email;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['required', 'string', new BangladeshPhone, Rule::unique('users', 'phone')->ignore($userId)],
            'email_password' => $isNewEmail ? ['required', 'string', 'current_password'] : ['exclude'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Another account uses this email.',
            'phone.unique' => 'Another account uses this phone number.',
            'email_password.required' => 'Enter your password to change your email.',
        ];
    }
}
