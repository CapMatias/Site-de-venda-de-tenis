<?php

namespace App\Services\Cart;

use App\Actions\Cart\ApplyCoupon;
use App\Actions\Shipping\QuoteShipping;
use App\Data\CouponResult;
use App\Enums\ShippingService;
use App\Exceptions\CouponRejected;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductColor;
use App\Models\User;
use App\Models\Variant;
use App\Services\Catalog\ProductPresenter;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Database\Eloquent\Collection;

/**
 * The cart as the customer sees it, computed on the server on every visit (docs/03 §3.6):
 * current prices and stock (changes are flagged once and saved), coupon re-validated,
 * shipping for the last CEP, totals, Pix price and installments.
 */
class CartSummary
{
    public function __construct(
        private CartService $carts,
        private ApplyCoupon $applyCoupon,
        private QuoteShipping $quoteShipping,
        private ProductPresenter $presenter,
        private Settings $settings,
    ) {}

    /** @return array<string, mixed> */
    public function build(?Cart $cart, ?User $user, ?string $cep = null, ?ShippingService $service = null): array
    {
        $lines = [];
        $priced = [];   // buyable lines, for the coupon
        $packages = []; // buyable lines, for shipping
        $subtotal = 0;

        foreach ($this->items($cart) as $item) {
            $variant = $item->variant;
            $color = $variant->color;
            $product = $color->product;
            $limit = $product->is_active ? $this->carts->limit($variant) : 0;
            $price = $color->currentPriceCents();
            $notices = [];

            if ($limit < 1) {
                $notices[] = 'Este tamanho esgotou. Troque o tamanho ou remova o item.';
            } elseif ($item->quantity > $limit) {
                $notices[] = "Ajustamos a quantidade para {$limit}, o disponível no momento.";
                $item->quantity = $limit;
            }
            if ($item->unit_price_cents > 0 && $item->unit_price_cents !== $price) {
                $notices[] = sprintf('O preço mudou de %s para %s.', Money::format($item->unit_price_cents), Money::format($price));
            }
            $item->unit_price_cents = $price;
            if ($item->isDirty()) {
                $item->save(); // the customer sees each change once
            }

            $total = $price * $item->quantity;
            if ($limit > 0) {
                $subtotal += $total;
                $priced[] = ['product' => $product, 'total_cents' => $total];
                $packages[] = ['variant' => $variant, 'quantity' => $item->quantity];
            }

            $lines[] = [
                ...$this->basics($item, $color),
                'brand' => $product->brand->name,
                'variant_id' => $variant->id,
                'sizes' => $color->variants
                    ->sortBy(fn (Variant $v) => (float) $v->size)
                    ->map(fn (Variant $v) => ['variant_id' => $v->id, 'size' => $v->size, 'available' => $v->available() > 0])
                    ->values()->all(),
                'max_quantity' => max(1, $limit),
                'available' => $limit > 0,
                'unit_price' => Money::format($price),
                'total' => Money::format($total),
                'notices' => $notices,
            ];
        }

        // Coupon: re-validated every time; dropped with the reason when it no longer applies.
        $discount = 0;
        $freeShippingCoupon = false;
        $coupon = null;
        $couponNotice = null;
        if ($cart?->coupon_code && $priced !== []) {
            try {
                $result = ($this->applyCoupon)($cart->coupon_code, $priced, $user);
                $discount = $result->discountCents;
                $freeShippingCoupon = $result->freeShipping;
                $coupon = ['code' => $result->coupon->code, 'label' => $result->label()];
            } catch (CouponRejected $e) {
                $couponNotice = "Cupom {$cart->coupon_code} removido. {$e->getMessage()}";
                $cart->update(['coupon_code' => null]);
            }
        }
        $goods = $subtotal - $discount;

        $shipping = null;
        $shippingCents = null;
        if ($cep !== null && $packages !== []) {
            $estimate = ($this->quoteShipping)($cep, $packages, $subtotal, $discount, $freeShippingCoupon);
            $chosen = $estimate->pick($service);
            $shippingCents = $chosen?->priceCents;
            $shipping = [...$estimate->toArray(), 'selected' => $chosen?->service->value];
        }

        $total = $goods + ($shippingCents ?? 0);
        $installments = Money::installments($total);
        $freeMin = $this->settings->int('free_shipping_min_cents');

        return [
            'items' => $lines,
            'count' => array_sum(array_column($lines, 'quantity')),
            'has_unavailable' => in_array(false, array_column($lines, 'available'), true),
            'coupon' => $coupon,
            'coupon_notice' => $couponNotice,
            'cep' => $cep,
            'shipping' => $shipping,
            'free_shipping' => $freeMin > 0 && ! $freeShippingCoupon && $lines !== [] ? [
                'remaining_cents' => max(0, $freeMin - $goods),
                'remaining' => Money::format(max(0, $freeMin - $goods)),
                'progress' => min(100, intdiv(max(0, $goods) * 100, $freeMin)),
            ] : null,
            'totals' => [
                'subtotal' => Money::format($subtotal),
                'discount' => $discount > 0 ? Money::format($discount) : null,
                'shipping' => match (true) {
                    $shippingCents === null => null,
                    $shippingCents === 0 => 'Grátis',
                    default => Money::format($shippingCents),
                },
                'total' => Money::format($total),
                // Pix discount applies to (subtotal − coupon), never to shipping (docs/04).
                'pix' => Money::format(Money::pixPrice($goods) + ($shippingCents ?? 0)),
                'pix_percent' => $this->settings->int('pix_discount_percent'),
                'installments' => $installments['count'],
                'installment' => Money::format($installments['value_cents']),
            ],
        ];
    }

    /**
     * Light, read-only version for the mini-cart and the header badge (shared on every page).
     *
     * @return array{count: int, items: list<array<string, mixed>>, subtotal: string}
     */
    public function mini(?Cart $cart): array
    {
        $lines = [];
        $subtotal = 0;
        foreach ($this->items($cart) as $item) {
            $color = $item->variant->color;
            $total = $color->currentPriceCents() * $item->quantity;
            $subtotal += $total;
            $lines[] = [...$this->basics($item, $color), 'total' => Money::format($total)];
        }

        return [
            'count' => (int) array_sum(array_column($lines, 'quantity')),
            'items' => $lines,
            'subtotal' => Money::format($subtotal),
        ];
    }

    /**
     * Validates and stores a coupon typed by the customer.
     *
     * @throws CouponRejected
     */
    public function applyCoupon(Cart $cart, string $code, ?User $user): CouponResult
    {
        $lines = [];
        foreach ($this->items($cart) as $item) {
            $color = $item->variant->color;
            $quantity = min($item->quantity, $color->product->is_active ? $this->carts->limit($item->variant) : 0);
            if ($quantity > 0) {
                $lines[] = ['product' => $color->product, 'total_cents' => $color->currentPriceCents() * $quantity];
            }
        }

        $result = ($this->applyCoupon)($code, $lines, $user);
        $cart->update(['coupon_code' => $result->coupon->code]);

        return $result;
    }

    /** @return array<string, mixed> */
    private function basics(CartItem $item, ProductColor $color): array
    {
        $image = $color->images->first();

        return [
            'id' => $item->id,
            'name' => $color->product->name,
            'url' => $this->presenter->url($color->product, $color),
            'image' => $image ? ['url' => $image->url(), 'alt' => $image->alt ?? $color->product->name] : null,
            'color' => $color->name,
            'size' => $item->variant->size,
            'quantity' => $item->quantity,
        ];
    }

    /** @return Collection<int, CartItem> */
    private function items(?Cart $cart): Collection
    {
        return $cart === null
            ? new Collection
            : $cart->items()
                ->with(['variant.color.product.brand', 'variant.color.images', 'variant.color.variants'])
                ->orderBy('id')
                ->get();
    }
}
