<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Models\Variant;
use App\Services\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Guest carts live behind a random token cookie; signed-in customers have one cart each.
 * The guest cart is merged into the customer's on login (docs/03 §3.6).
 */
class CartService
{
    public const COOKIE = 'carrinho';

    public const CEP_COOKIE = 'cep';

    private const COOKIE_MINUTES = 60 * 24 * 60; // 60 days

    public function __construct(private Settings $settings) {}

    public function current(Request $request): ?Cart
    {
        if ($user = $request->user()) {
            return Cart::query()->where('user_id', $user->id)->first();
        }

        $token = $request->cookie(self::COOKIE);

        return is_string($token) && $token !== ''
            ? Cart::query()->whereNull('user_id')->where('token', $token)->first()
            : null;
    }

    public function currentOrCreate(Request $request): Cart
    {
        if ($cart = $this->current($request)) {
            return $cart;
        }
        if ($user = $request->user()) {
            return Cart::query()->create(['user_id' => $user->id]);
        }

        $token = Str::random(40);
        Cookie::queue(self::COOKIE, $token, self::COOKIE_MINUTES);

        return Cart::query()->create(['token' => $token]);
    }

    public function owns(Request $request, CartItem $item): bool
    {
        return $this->current($request)?->id === $item->cart_id;
    }

    /** The most a customer can have of a variant: the per-item cap or what is in stock. */
    public function limit(Variant $variant): int
    {
        return min($this->settings->int('max_quantity_per_item'), $variant->available());
    }

    /** @throws ValidationException */
    public function add(Cart $cart, Variant $variant, int $quantity): void
    {
        $this->assertBuyable($variant);

        $item = $cart->items()->firstOrNew(['variant_id' => $variant->id]);
        $item->quantity = $this->checkedQuantity($variant, ($item->exists ? $item->quantity : 0) + $quantity);
        $item->unit_price_cents = $variant->color->currentPriceCents();
        $item->save();

        $this->touch($cart);
    }

    /** @throws ValidationException */
    public function setQuantity(CartItem $item, int $quantity): void
    {
        $item->quantity = $this->checkedQuantity($item->variant, $quantity);
        $item->save();

        $this->touch($item->cart);
    }

    /**
     * Swap the size keeping colour and quantity; merges into a line that already has that size.
     *
     * @throws ValidationException
     */
    public function changeSize(CartItem $item, Variant $variant): void
    {
        if ($variant->product_color_id !== $item->variant->product_color_id) {
            throw ValidationException::withMessages(['variant_id' => 'Escolha um tamanho desta cor.']);
        }
        if ($variant->id === $item->variant_id) {
            return;
        }
        $this->assertBuyable($variant);

        DB::transaction(function () use ($item, $variant) {
            $target = $item->cart->items()->firstOrNew(['variant_id' => $variant->id]);
            $target->quantity = min(($target->exists ? $target->quantity : 0) + $item->quantity, $this->limit($variant));
            $target->unit_price_cents = $variant->color->currentPriceCents();
            $target->save();
            $item->delete();
        });

        $this->touch($item->cart);
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
        $this->touch($item->cart);
    }

    public function moveToWishlist(CartItem $item, User $user): void
    {
        $user->wishlists()->firstOrCreate(['product_id' => $item->variant->color->product_id]);
        $this->remove($item);
    }

    /** On login: guest lines join the customer's cart (capped by stock), then the guest cart is dropped. */
    public function mergeGuestCart(Request $request, User $user): void
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || $token === '') {
            return;
        }
        Cookie::queue(Cookie::forget(self::COOKIE));

        $guest = Cart::query()->whereNull('user_id')->where('token', $token)->with('items.variant')->first();
        if ($guest === null) {
            return;
        }

        DB::transaction(function () use ($guest, $user) {
            $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

            foreach ($guest->items as $item) {
                $target = $cart->items()->firstOrNew(['variant_id' => $item->variant_id]);
                $quantity = min(($target->exists ? $target->quantity : 0) + $item->quantity, $this->limit($item->variant));
                if ($quantity < 1) {
                    continue; // sold out meanwhile
                }
                $target->quantity = $quantity;
                if (! $target->exists) {
                    $target->unit_price_cents = $item->unit_price_cents; // keep what the customer saw, so a change is flagged
                }
                $target->save();
            }

            $cart->coupon_code ??= $guest->coupon_code;
            $cart->last_activity_at = now();
            $cart->save();
            $guest->delete();
        });
    }

    /** "Lembra o último CEP" (docs/03 §3.6). */
    public function rememberCep(string $cep): void
    {
        Cookie::queue(self::CEP_COOKIE, (string) preg_replace('/\D/', '', $cep), 60 * 24 * 90);
    }

    public function lastCep(Request $request): ?string
    {
        $cep = $request->cookie(self::CEP_COOKIE);

        return is_string($cep) && preg_match('/^\d{8}$/', $cep) ? $cep : null;
    }

    /** @throws ValidationException */
    private function assertBuyable(Variant $variant): void
    {
        if (! $variant->color->product->is_active || $variant->available() < 1) {
            throw ValidationException::withMessages(['variant_id' => 'Este tamanho esgotou. Escolha outro ou peça para ser avisado.']);
        }
    }

    /** @throws ValidationException */
    private function checkedQuantity(Variant $variant, int $quantity): int
    {
        $available = $variant->available();
        if ($quantity > $available) {
            throw ValidationException::withMessages(['quantity' => $available === 1
                ? 'Só temos 1 unidade neste tamanho.'
                : "Só temos {$available} unidades neste tamanho."]);
        }

        $max = $this->settings->int('max_quantity_per_item');
        if ($quantity > $max) {
            throw ValidationException::withMessages(['quantity' => "Você pode levar até {$max} unidades de cada item."]);
        }

        return max(1, $quantity);
    }

    private function touch(Cart $cart): void
    {
        // New activity restarts the abandoned-cart e-mails.
        $cart->forceFill(['last_activity_at' => now(), 'abandoned_emails' => 0])->save();
    }
}
