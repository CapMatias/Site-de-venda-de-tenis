<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Scheduled mass "preço por" (docs/06): ApplyPromotions writes sale prices at start and restores them at the end.
 *
 * @property list<int> $product_color_ids
 * @property array<int, int|null>|null $previous_prices
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 */
class Promotion extends Model
{
    protected $fillable = ['name', 'percent', 'product_color_ids', 'previous_prices', 'starts_at', 'ends_at', 'status'];

    protected function casts(): array
    {
        return [
            'product_color_ids' => 'array',
            'previous_prices' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function priceFor(ProductColor $color): int
    {
        return intdiv($color->price_cents * (100 - $this->percent), 100);
    }
}
