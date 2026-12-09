<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property Carbon $happened_at */
class TrackingEvent extends Model
{
    protected $fillable = ['order_id', 'status', 'description', 'location', 'happened_at'];

    protected function casts(): array
    {
        return [
            'happened_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
