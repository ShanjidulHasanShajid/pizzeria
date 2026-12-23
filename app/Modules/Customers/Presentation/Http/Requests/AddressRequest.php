<?php

declare(strict_types=1);

namespace App\Modules\Customers\Presentation\Http\Requests;

use App\Modules\Customers\Application\DTOs\SaveAddressInput;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The address form. Here the shape is checked; lengths and the zone are checked further inside.
 */
final class AddressRequest extends FormRequest
{
    /** Whose address it is, is checked by the use case: it looks only at those of this customer. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['nullable', 'string', 'max:1000'],
            'address' => ['nullable', 'string', 'max:2000'],
            'area' => ['nullable', 'string', 'max:1000'],
            'delivery_zone_id' => ['nullable', 'integer', 'min:1'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function toInput(int $userId, ?int $id): SaveAddressInput
    {
        return new SaveAddressInput(
            $id,
            $userId,
            $this->string('label')->toString(),
            $this->string('address')->toString(),
            $this->string('area')->toString(),
            $this->filled('delivery_zone_id') ? $this->integer('delivery_zone_id') : null,
            $this->boolean('is_default'),
        );
    }
}
