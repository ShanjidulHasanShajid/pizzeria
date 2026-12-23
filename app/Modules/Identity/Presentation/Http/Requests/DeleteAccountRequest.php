<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class DeleteAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['delete_password' => ['required', 'string', 'current_password']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['delete_password.required' => 'Enter your password to delete your account.'];
    }
}
