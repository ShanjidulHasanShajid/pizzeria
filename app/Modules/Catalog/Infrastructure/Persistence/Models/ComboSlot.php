<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A row of combo_slots. Storage only: the rules live in Domain\Entities\ComboSlot.
 *
 * @property int $id
 * @property int $product_id
 * @property string $name
 * @property int $quantity
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ComboSlot extends Model
{
    /**
     * product_id is not here: slots are always created through $product->comboSlots()->create().
     *
     * @var list<string>
     */
    protected $fillable = ['name', 'quantity', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'quantity' => 'integer',
            'sort' => 'integer',
        ];
    }

    /**
     * The combo this slot belongs to.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<ComboChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(ComboChoice::class);
    }
}
