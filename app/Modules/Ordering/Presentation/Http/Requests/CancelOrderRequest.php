<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Requests;

use App\Modules\Ordering\Application\DTOs\CancelOrderInput;
use App\Modules\Ordering\Domain\Entities\Order;
use Illuminate\Foundation\Http\FormRequest;

final class CancelOrderRequest extends FormRequest
{
    /** The route already requires the gate "manage-orders". */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:'.Order::REASON_MAX_LENGTH]];
    }

    public function toInput(int $orderId): CancelOrderInput
    {
        return new CancelOrderInput($orderId, $this->string('reason')->toString(), (int) $this->user()?->getAuthIdentifier());
    }
}
