<?php

namespace App\Models;

use Database\Factories\VariantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variant extends Model
{
    /** @use HasFactory<VariantFactory> */
    use HasFactory;

    protected $fillable = [
        'product_color_id', 'size', 'sku', 'ean', 'stock', 'reserved',
        'weight_grams', 'height_cm', 'width_cm', 'length_cm',
    ];

    /** Units that can still be sold (stock minus reservations of unpaid orders). */
    public function available(): int
    {
        return max(0, $this->stock - $this->reserved);
    }

    /** @return BelongsTo<ProductColor, $this> */
    public function color(): BelongsTo
    {
        return $this->belongsTo(ProductColor::class, 'product_color_id');
    }

    /** @return HasMany<StockMovement, $this> */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** @return HasMany<StockAlert, $this> */
    public function alerts(): HasMany
    {
        return $this->hasMany(StockAlert::class);
    }
}
