<?php

namespace App\Services\Cart;

use App\Actions\Cart\ApplyCoupon;
use App\Actions\Shipping\QuoteShipping;
use App\Data\CouponResult;
use App\Data\ShippingEstimate;
use App\Data\ShippingQuote;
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
 * The cart computed on the server on every visit (docs/03 §3.6): current prices and stock (changes
 * are flagged once and saved), coupon re-validated, shipping, totals, Pix price and installments.
 * compute() holds the numbers; CreateOrder charges exactly what it returns.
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

    /**
     * @return array{
     *     lines: list<array{item: CartItem, price: int, limit: int, notices: list<string>}>,
     *     subtotal: int, discount: int, coupon: ?CouponResult, coupon_notice: ?string,
     *     estimate: ?ShippingEstimate, shipping: ?ShippingQuote, goods: int, total: int
     * }
     */
    public function compute(?Cart $cart, ?User $user, ?string $cep = null, ?ShippingService $service = null): array
    {
        $lines = [];
        $priced = [];   // buyable lines, for the coupon
        $packages = []; // buyable lines, for shipping
        $subtotal = 0;

        foreach ($this->items($cart) as $item) {
            $variant = $item->variant;
            $color = $variant->color;
            $limit = $color->product->is_active ? $this->carts->limit($variant) : 0;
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

            if ($limit > 0) {
                $subtotal += $price * $item->quantity;
                $priced[] = ['product' => $color->product, 'total_cents' => $price * $item->quantity];
                $packages[] = ['variant' => $variant, 'quantity' => $item->quantity];
            }
            $lines[] = ['item' => $item, 'price' => $price, 'limit' => $limit, 'notices' => $notices];
        }

        // Coupon: re-validated every time; dropped with the reason when it no longer applies.
        $coupon = null;
        $couponNotice = null;
        if ($cart?->coupon_code && $priced !== []) {
            try {
                $coupon = ($this->applyCoupon)($cart->coupon_code, $priced, $user);
            } catch (CouponRejected $e) {
                $couponNotice = "Cupom {$cart->coupon_code} removido. {$e->getMessage()}";
                $cart->update(['coupon_code' => null]);
            }
        }
        $discount = $coupon->discountCents ?? 0;
        $goods = $subtotal - $discount;

        $estimate = $cep !== null && $packages !== []
            ? ($this->quoteShipping)($cep, $packages, $subtotal, $discount, $coupon->freeShipping ?? false)
            : null;
        $shipping = $estimate?->pick($service);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon,
            'coupon_notice' => $couponNotice,
            'estimate' => $estimate,
            'shipping' => $shipping,
            'goods' => $goods,
            'total' => $goods + ($shipping->priceCents ?? 0),
        ];
    }

    /** @return array<string, mixed> props of the cart page and the checkout summary */
    public function build(?Cart $cart, ?User $user, ?string $cep = null, ?ShippingService $service = null): array
    {
        $calc = $this->compute($cart, $user, $cep, $service);

        $lines = array_map(function (array $line) {
            $item = $line['item'];
            $color = $item->variant->color;

            return [
                ...$this->basics($item, $color),
                'brand' => $color->product->brand->name,
                'variant_id' => $item->variant_id,
                'sizes' => $color->variants
                    ->sortBy(fn (Variant $v) => (float) $v->size)
                    ->map(fn (Variant $v) => ['variant_id' => $v->id, 'size' => $v->size, 'available' => $v->available() > 0])
                    ->values()->all(),
                'max_quantity' => max(1, $line['limit']),
                'available' => $line['limit'] > 0,
                'unit_price' => Money::format($line['price']),
                'total' => Money::format($line['price'] * $item->quantity),
                'notices' => $line['notices'],
            ];
        }, $calc['lines']);

        $shippingCents = $calc['shipping']?->priceCents;
        $installments = Money::installments($calc['total']);
        $freeMin = $this->settings->int('free_shipping_min_cents');
        $freeShippingCoupon = $calc['coupon']->freeShipping ?? false;

        return [
            'items' => $lines,
            'count' => array_sum(array_column($lines, 'quantity')),
            'has_unavailable' => in_array(false, array_column($lines, 'available'), true),
            'coupon' => $calc['coupon'] ? ['code' => $calc['coupon']->coupon->code, 'label' => $calc['coupon']->label()] : null,
            'coupon_notice' => $calc['coupon_notice'],
            'cep' => $cep,
            'shipping' => $calc['estimate'] ? [...$calc['estimate']->toArray(), 'selected' => $calc['shipping']?->service->value] : null,
            'free_shipping' => $freeMin > 0 && ! $freeShippingCoupon && $lines !== [] ? [
                'remaining_cents' => max(0, $freeMin - $calc['goods']),
                'remaining' => Money::format(max(0, $freeMin - $calc['goods'])),
                'progress' => min(100, intdiv(max(0, $calc['goods']) * 100, $freeMin)),
            ] : null,
            'totals' => [
                'subtotal' => Money::format($calc['subtotal']),
                'discount' => $calc['discount'] > 0 ? Money::format($calc['discount']) : null,
                'shipping' => match (true) {
                    $shippingCents === null => null,
                    $shippingCents === 0 => 'Grátis',
                    default => Money::format($shippingCents),
                },
                'total' => Money::format($calc['total']),
                'total_cents' => $calc['total'], // analytics value
                // Pix discount applies to (subtotal − coupon), never to shipping (docs/04).
                'pix' => Money::format(Money::pixPrice($calc['goods']) + ($shippingCents ?? 0)),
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
