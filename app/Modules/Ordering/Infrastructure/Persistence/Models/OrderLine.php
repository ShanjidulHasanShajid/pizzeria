<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Persistence\Models;

use App\Modules\Ordering\Domain\Enums\OrderLineType;
use Illuminate\Database\Eloquent\Model;

/**
 * A row of order_lines: a copy from the moment of ordering. Amounts are in poisha.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderLineType $type
 * @property int|null $product_id
 * @property int|null $variant_id
 * @property string $product_name
 * @property string $variant_label
 * @property string $kitchen_station
 * @property list<array{group: string, name: string, price: int}> $options
 * @property array<int, list<int>>|null $option_ids
 * @property string|null $note
 * @property int $unit_price
 * @property int $quantity
 * @property int $line_total
 */
class OrderLine extends Model
{
    /**
     * order_id is not here: lines are always created through $order->lines().
     *
     * @var list<string>
     */
    protected $fillable = [
        'type', 'product_id', 'variant_id', 'product_name', 'variant_label', 'kitchen_station', 'options', 'option_ids', 'note', 'unit_price', 'quantity', 'line_total',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'type' => OrderLineType::class,
            'product_id' => 'integer',
            'variant_id' => 'integer',
            'options' => 'array',
            'option_ids' => 'array',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'line_total' => 'integer',
        ];
    }
}
