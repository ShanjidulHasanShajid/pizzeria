<?php

declare(strict_types=1);

namespace App\Modules\Ordering\Infrastructure\Persistence\Models;

use App\Modules\Ordering\Domain\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A row of order_status_histories. Rows are only added.
 *
 * @property int $id
 * @property int $order_id
 * @property OrderStatus|null $from_status
 * @property OrderStatus $to_status
 * @property string|null $note
 * @property int|null $changed_by
 * @property Carbon $created_at
 */
class OrderStatusHistory extends Model
{
    /** The table has no such column. */
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = ['from_status', 'to_status', 'note', 'changed_by'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'changed_by' => 'integer',
        ];
    }
}
