<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShippingService;
use App\Services\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property OrderStatus $status
 * @property ShippingService $shipping_service
 * @property array<string, mixed> $shipping_address
 * @property Carbon|null $delivered_at
 * @property Carbon|null $review_invited_at
 */
class Order extends Model
{
    protected $fillable = ['number', 'user_id', 'status', 'shipping_address', 'shipping_service', 'shipping_cents', 'shipping_days', 'shipping_fallback', 'subtotal_cents', 'discount_cents', 'pix_discount_cents', 'total_cents', 'coupon_code', 'tracking_code', 'label_url', 'invoice_number', 'invoice_key', 'invoice_url', 'invoice_path', 'invoice_status', 'customer_ip', 'shipping_label_id', 'delivered_at', 'review_invited_at'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'shipping_service' => ShippingService::class,
            'shipping_address' => 'array',
            'shipping_fallback' => 'boolean',
            'delivered_at' => 'datetime',
            'review_invited_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /** Pix gets its discount on (subtotal − coupon), never on shipping; other methods pay the full total (docs/04). */
    public function applyPaymentMethod(PaymentMethod $method): void
    {
        $goods = $this->subtotal_cents - $this->discount_cents;
        $this->pix_discount_cents = $method === PaymentMethod::Pix ? Money::pixDiscount($goods) : 0;
        $this->total_cents = $goods - $this->pix_discount_cents + $this->shipping_cents;
        $this->save();
    }

    /** Public tracking page; works for Correios and Melhor Envio codes. */
    public function trackingUrl(): ?string
    {
        return $this->tracking_code ? 'https://www.melhorrastreio.com.br/rastreio/'.rawurlencode($this->tracking_code) : null;
    }

    public function cardAttempts(): int
    {
        return $this->payments()->whereIn('method', [PaymentMethod::CreditCard, PaymentMethod::DebitCard])->count();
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
