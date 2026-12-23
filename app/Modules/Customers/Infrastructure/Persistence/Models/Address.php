<?php

declare(strict_types=1);

namespace App\Modules\Customers\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A row of addresses.
 *
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $address
 * @property string|null $area
 * @property int|null $delivery_zone_id
 * @property bool $is_default
 * @property Carbon|null $deleted_at
 */
class Address extends Model
{
    use SoftDeletes;

    /**
     * user_id and is_default are not here: the repository sets them one by one.
     *
     * @var list<string>
     */
    protected $fillable = ['label', 'address', 'area', 'delivery_zone_id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'delivery_zone_id' => 'integer',
            'is_default' => 'boolean',
        ];
    }
}
