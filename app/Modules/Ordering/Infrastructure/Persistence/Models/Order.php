<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Persistence\Models;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Enums\PaymentMethod;
use App\Modules\Ordering\Domain\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A row of orders. Storage only: the rules live in Domain\Entities\Order. Amounts are in poisha.
 *
 * @property int $id
 * @property string $order_number
 * @property string $idempotency_key
 * @property int|null $user_id
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property OrderType $type
 * @property int|null $location_id
 * @property string $location_name
 * @property int|null $delivery_zone_id
 * @property string|null $zone_name
 * @property string|null $delivery_address
 * @property Carbon|null $scheduled_at
 * @property string|null $notes
 * @property string|null $recipient_name
 * @property string|null $recipient_phone
 * @property string|null $gift_message
 * @property int $subtotal
 * @property int $discount
 * @property int $delivery_fee
 * @property int $vat
 * @property int $total
 * @property OrderStatus $status
 * @property PaymentMethod $payment_method
 * @property PaymentStatus $payment_status
 * @property string|null $cancelled_reason
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, OrderLine> $lines
 * @property-read Collection<int, OrderStatusHistory> $history
 */
class Order extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'order_number', 'idempotency_key', 'user_id',
        'customer_name', 'customer_phone', 'customer_email',
        'type', 'location_id', 'location_name', 'delivery_zone_id', 'zone_name', 'delivery_address', 'scheduled_at', 'notes',
        'recipient_name', 'recipient_phone', 'gift_message',
        'subtotal', 'discount', 'delivery_fee', 'vat', 'total',
        'status', 'payment_method', 'payment_status', 'cancelled_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'type' => OrderType::class,
            'location_id' => 'integer',
            'delivery_zone_id' => 'integer',
            'scheduled_at' => 'datetime',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'delivery_fee' => 'integer',
            'vat' => 'integer',
            'total' => 'integer',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
        ];
    }

    /**
     * @return HasMany<OrderLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(OrderLine::class)->orderBy('id');
    }

    /**
     * Oldest first.
     *
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }
}
