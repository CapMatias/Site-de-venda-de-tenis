<?php

namespace App\Data;

use App\Enums\CouponType;
use App\Models\Coupon;
use App\Services\Money;

final readonly class CouponResult
{
    public function __construct(
        public Coupon $coupon,
        public int $discountCents,
        public bool $freeShipping,
    ) {}

    public function label(): string
    {
        return match ($this->coupon->type) {
            CouponType::Percent => "{$this->coupon->value}% de desconto",
            CouponType::Fixed => Money::format($this->coupon->value).' de desconto',
            CouponType::FreeShipping => 'Frete grátis no PAC',
        };
    }
}
