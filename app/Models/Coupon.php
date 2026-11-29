<?php

namespace App\Models;

use App\Enums\CouponType;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property CouponType $type
 * @property int $value percent (1–100) or cents
 * @property int $min_order_cents
 * @property int|null $max_uses
 * @property int|null $uses_per_user
 * @property int $used_count
 * @property bool $first_purchase_only
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property bool $is_active
 * @property array{brands?: list<int>, categories?: list<int>, products?: list<int>}|null $restrictions
 */
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected $fillable = ['code', 'type', 'value', 'min_order_cents', 'max_uses', 'uses_per_user', 'used_count', 'first_purchase_only', 'starts_at', 'ends_at', 'is_active', 'restrictions'];

    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'first_purchase_only' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'restrictions' => 'array',
        ];
    }

    /** @return HasMany<CouponRedemption, $this> */
    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }
}
