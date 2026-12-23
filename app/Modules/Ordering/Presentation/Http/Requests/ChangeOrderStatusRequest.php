<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Presentation\Http\Requests;

use App\Modules\Ordering\Application\DTOs\ChangeOrderStatusInput;
use App\Modules\Ordering\Domain\Entities\Order;
use App\Modules\Ordering\Domain\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Whether the step is allowed is decided by the order, not here.
 */
final class ChangeOrderStatusRequest extends FormRequest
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
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:'.Order::NOTE_MAX_LENGTH],
        ];
    }

    public function toInput(int $orderId): ChangeOrderStatusInput
    {
        return new ChangeOrderStatusInput(
            $orderId,
            OrderStatus::from($this->string('status')->toString()),
            $this->string('note')->toString(),
            (int) $this->user()?->getAuthIdentifier(),
        );
    }
}
