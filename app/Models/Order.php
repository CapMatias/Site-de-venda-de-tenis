<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ShippingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property OrderStatus $status
 * @property ShippingService $shipping_service
 * @property array<string, mixed> $shipping_address
 */
class Order extends Model
{
    protected $fillable = ['number', 'user_id', 'status', 'shipping_address', 'shipping_service', 'shipping_cents', 'shipping_days', 'shipping_fallback', 'subtotal_cents', 'discount_cents', 'pix_discount_cents', 'total_cents', 'coupon_code', 'tracking_code', 'label_url', 'invoice_number', 'invoice_key', 'invoice_url', 'invoice_status', 'customer_ip'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'shipping_service' => ShippingService::class,
            'shipping_address' => 'array',
            'shipping_fallback' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<TrackingEvent, $this> */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class);
    }

    /** @return HasMany<ReturnRequest, $this> */
    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }
}
