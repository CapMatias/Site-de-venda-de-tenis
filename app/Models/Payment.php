<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property PaymentMethod $method
 * @property PaymentStatus $status
 * @property Carbon|null $expires_at
 * @property array<string, mixed>|null $raw_response
 */
class Payment extends Model
{
    protected $fillable = ['order_id', 'provider', 'provider_id', 'method', 'status', 'amount_cents', 'installments', 'card_brand', 'card_last4', 'pix_qr_code', 'pix_qr_base64', 'boleto_url', 'boleto_barcode', 'expires_at', 'reminded_at', 'raw_response'];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'expires_at' => 'datetime',
            'reminded_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
