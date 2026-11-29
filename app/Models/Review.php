<?php

namespace App\Models;

use App\Enums\ReviewFit;
use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ReviewFit|null $fit
 * @property ReviewStatus $status
 */
class Review extends Model
{
    protected $fillable = ['product_id', 'user_id', 'order_id', 'rating', 'title', 'body', 'fit', 'status', 'store_reply', 'helpful_count'];

    protected function casts(): array
    {
        return [
            'fit' => ReviewFit::class,
            'status' => ReviewStatus::class,
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<ReviewPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ReviewPhoto::class);
    }
}
