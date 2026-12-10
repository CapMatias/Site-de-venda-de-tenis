<?php

namespace App\Actions\Cart;

use App\Data\CouponResult;
use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Exceptions\CouponRejected;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Money;

/**
 * Validates a coupon against the cart on the server (docs/03 §3.6) with a clear reason when it
 * does not apply. Runs on every cart render and again when the order is created (Phase 4).
 */
class ApplyCoupon
{
    /**
     * @param  list<array{product: Product, total_cents: int}>  $lines  buyable cart lines
     *
     * @throws CouponRejected
     */
    public function __invoke(string $code, array $lines, ?User $user): CouponResult
    {
        $coupon = Coupon::query()->where('code', mb_strtoupper(trim($code)))->first();

        if ($coupon === null || ! $coupon->is_active) {
            throw new CouponRejected('Cupom não encontrado. Confira o código.');
        }
        if ($coupon->starts_at?->isFuture()) {
            throw new CouponRejected('Este cupom ainda não está valendo.');
        }
        if ($coupon->ends_at?->isPast()) {
            throw new CouponRejected('Este cupom expirou.');
        }
        // Uses are recorded at payment, so unpaid orders with the coupon count too (no stacking Pix orders).
        $unpaid = fn () => Order::query()->where('status', OrderStatus::PendingPayment)->where('coupon_code', $coupon->code);
        if ($coupon->max_uses !== null && $coupon->used_count + $unpaid()->count() >= $coupon->max_uses) {
            throw new CouponRejected('Este cupom esgotou.');
        }
        if ($user === null && ($coupon->first_purchase_only || $coupon->uses_per_user !== null)) {
            throw new CouponRejected('Entre na sua conta para usar este cupom.');
        }
        if ($user !== null && $coupon->uses_per_user !== null
            && $coupon->redemptions()->where('user_id', $user->id)->count() + $unpaid()->where('user_id', $user->id)->count() >= $coupon->uses_per_user) {
            throw new CouponRejected('Você já usou este cupom.');
        }
        if ($user !== null && $coupon->first_purchase_only
            && $user->orders()->where('status', '!=', OrderStatus::Canceled)->exists()) {
            throw new CouponRejected('Este cupom vale só para a primeira compra.');
        }

        $subtotal = array_sum(array_column($lines, 'total_cents'));
        if ($subtotal < $coupon->min_order_cents) {
            throw new CouponRejected('Este cupom vale para compras a partir de '.Money::format($coupon->min_order_cents).'.');
        }

        $eligible = array_sum(array_column(array_filter($lines, fn (array $line) => $this->covers($coupon, $line['product'])), 'total_cents'));
        if ($eligible === 0) {
            throw new CouponRejected('Este cupom não vale para os produtos do seu carrinho.');
        }

        $discount = match ($coupon->type) {
            CouponType::Percent => intdiv($eligible * min(100, $coupon->value), 100),
            CouponType::Fixed => min($coupon->value, $eligible),
            CouponType::FreeShipping => 0,
        };

        return new CouponResult($coupon, $discount, $coupon->type === CouponType::FreeShipping);
    }

    /** No restrictions = whole cart; otherwise the product must match a listed brand, category or product. */
    private function covers(Coupon $coupon, Product $product): bool
    {
        $restrictions = $coupon->restrictions ?? [];
        $ids = fn (string $key) => array_map('intval', (array) ($restrictions[$key] ?? []));

        if ($ids('brands') === [] && $ids('categories') === [] && $ids('products') === []) {
            return true;
        }

        return in_array($product->brand_id, $ids('brands'), true)
            || in_array($product->category_id, $ids('categories'), true)
            || in_array($product->id, $ids('products'), true);
    }
}
