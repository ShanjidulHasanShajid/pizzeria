<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A row of combo_choices. The upcharge is in poisha.
 *
 * @property int $id
 * @property int $combo_slot_id
 * @property int $product_id
 * @property int $variant_id
 * @property int $upcharge
 * @property bool $is_default
 * @property int $sort
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ComboChoice extends Model
{
    /**
     * combo_slot_id is not here: choices are always created through $slot->choices()->create().
     *
     * @var list<string>
     */
    protected $fillable = ['product_id', 'variant_id', 'upcharge', 'is_default', 'sort'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'combo_slot_id' => 'integer',
            'product_id' => 'integer',
            'variant_id' => 'integer',
            'upcharge' => 'integer',
            'is_default' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /**
     * The item that can be picked.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariant, $this>
     */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }
}
