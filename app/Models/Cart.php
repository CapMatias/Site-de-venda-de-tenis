<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string|null $token
 * @property string|null $coupon_code
 * @property Carbon|null $last_activity_at
 * @property Carbon|null $abandoned_notified_at
 */
class Cart extends Model
{
    protected $fillable = ['user_id', 'token', 'coupon_code', 'last_activity_at', 'abandoned_notified_at', 'abandoned_emails'];

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
            'abandoned_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CartItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }
}
