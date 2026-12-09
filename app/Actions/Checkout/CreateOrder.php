<?php

namespace App\Actions\Checkout;

use App\Enums\OrderStatus;
use App\Enums\ShippingService;
use App\Exceptions\CartChanged;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CartSummary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns the cart into an order (docs/04 step 2): everything is recalculated on the server, stock is
 * reserved atomically and the cart is emptied. Payment happens next, on the order page.
 */
class CreateOrder
{
    public function __construct(private CartSummary $summary) {}

    /**
     * @throws CartChanged
     * @throws ValidationException
     */
    public function __invoke(User $user, Cart $cart, Address $address, ?ShippingService $service, string $ip): Order
    {
        $calc = $this->summary->compute($cart, $user, $address->cep, $service);

        if ($calc['lines'] === []) {
            throw ValidationException::withMessages(['cart' => 'Seu carrinho está vazio.']);
        }
        foreach ($calc['lines'] as $line) {
            if ($line['limit'] < 1 || $line['notices'] !== []) {
                throw new CartChanged;
            }
        }
        if ($calc['coupon_notice'] !== null) {
            throw new CartChanged($calc['coupon_notice']);
        }
        $shipping = $calc['shipping'] ?? throw ValidationException::withMessages(['shipping' => 'Não entregamos neste CEP. Escolha outro endereço.']);

        return DB::transaction(function () use ($user, $cart, $address, $ip, $calc, $shipping) {
            $order = Order::query()->create([
                'number' => Str::random(20), // replaced below by a short number from the id
                'user_id' => $user->id,
                'status' => OrderStatus::PendingPayment,
                'shipping_address' => $address->only(['recipient', 'cep', 'street', 'number', 'complement', 'neighborhood', 'city', 'state', 'ibge_code']),
                'shipping_service' => $shipping->service,
                'shipping_cents' => $shipping->priceCents,
                'shipping_days' => $shipping->days,
                'shipping_fallback' => (bool) $calc['estimate']?->fallback,
                'subtotal_cents' => $calc['subtotal'],
                'discount_cents' => $calc['discount'],
                'pix_discount_cents' => 0,
                'total_cents' => $calc['total'],
                'coupon_code' => $calc['coupon']?->coupon->code,
                'customer_ip' => $ip,
            ]);
            $order->update(['number' => (string) (100000 + $order->id)]);

            foreach ($calc['lines'] as $line) {
                $item = $line['item'];
                $variant = $item->variant;

                // Atomic reservation: no row updated = sold out meanwhile (rolls everything back).
                $reserved = DB::update(
                    'UPDATE variants SET reserved = reserved + ? WHERE id = ? AND stock - reserved >= ?',
                    [$item->quantity, $variant->id, $item->quantity],
                );
                if ($reserved === 0) {
                    throw new CartChanged("{$variant->color->product->name} tamanho {$variant->size} acabou de esgotar. Confira seu carrinho.");
                }

                $order->items()->create([
                    'variant_id' => $variant->id,
                    'product_name' => $variant->color->product->name,
                    'color_name' => $variant->color->name,
                    'size' => $variant->size,
                    'sku' => $variant->sku,
                    'image_path' => $variant->color->images->first()?->url(),
                    'unit_cents' => $line['price'],
                    'quantity' => $item->quantity,
                ]);
            }

            $order->events()->create(['status' => OrderStatus::PendingPayment->value, 'note' => 'Pedido criado.']);
            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            return $order;
        });
    }
}
