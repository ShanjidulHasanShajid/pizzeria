<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Requests;

use App\Modules\Ordering\Application\DTOs\TrackOrderInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Checks only that both fields are filled in. Whether they fit together is the answer of the use
 * case, with one message for every reason.
 */
final class TrackOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'number' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'number' => 'order number',
            'phone' => 'mobile number',
        ];
    }

    public function toInput(): TrackOrderInput
    {
        return new TrackOrderInput($this->string('number')->toString(), $this->string('phone')->toString());
    }
}
