<?php

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Order;
use App\Models\ProductColor;
use App\Models\User;
use App\Models\Variant;
use App\Services\Cart\CartService;
use Inertia\Testing\AssertableInertia as Assert;

function cartVariant(int $priceCents = 20000, int $stock = 10, array $attributes = []): Variant
{
    $color = ProductColor::factory()->create(['price_cents' => $priceCents, 'sale_price_cents' => null]);

    return Variant::factory()->create(['product_color_id' => $color->id, 'stock' => $stock, 'reserved' => 0, 'size' => '40', ...$attributes]);
}

/** Adds as a guest and returns the cart cookie token. */
function guestCart($test, Variant $variant, int $quantity = 1): string
{
    $response = $test->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => $quantity]);
    $response->assertSessionHasNoErrors();

    return $response->getCookie(CartService::COOKIE)->getValue();
}

function makeCoupon(array $attributes): Coupon
{
    return Coupon::factory()->create([
        'type' => CouponType::Percent, 'value' => 10, 'min_order_cents' => 0, 'is_active' => true, ...$attributes,
    ]);
}

function paidOrder(User $user): Order
{
    return Order::query()->create([
        'number' => 'P'.random_int(10000, 99999), 'user_id' => $user->id, 'status' => OrderStatus::Paid,
        'shipping_address' => ['cep' => '01001000'], 'shipping_service' => 'pac', 'shipping_cents' => 0,
        'shipping_days' => 7, 'subtotal_cents' => 10000, 'total_cents' => 10000,
    ]);
}

// --- Adding and editing (docs/03 §3.6)

it('keeps a guest cart behind a cookie', function () {
    $variant = cartVariant();

    $token = guestCart($this, $variant);
    $this->withCookie(CartService::COOKIE, $token)
        ->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => 2])
        ->assertSessionHasNoErrors();

    $cart = Cart::query()->where('token', $token)->firstOrFail();
    expect($cart->user_id)->toBeNull()
        ->and($cart->items()->sole()->only(['quantity', 'unit_price_cents']))->toBe(['quantity' => 3, 'unit_price_cents' => 20000]);
});

it('sends "Comprar" straight to the cart', function () {
    $this->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1, 'comprar' => true])
        ->assertRedirect('/carrinho');
});

it('respects stock and the per-item limit', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(stock: 2)->id, 'quantity' => 3])
        ->assertSessionHasErrors(['quantity' => 'Só temos 2 unidades neste tamanho.']);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 6])
        ->assertSessionHasErrors(['quantity' => 'Você pode levar até 5 unidades de cada item.']);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(stock: 0)->id, 'quantity' => 1])
        ->assertSessionHasErrors('variant_id');
});

it('changes quantity and size inside the cart, merging equal sizes', function () {
    $user = User::factory()->create();
    $size40 = cartVariant();
    $size41 = Variant::factory()->create(['product_color_id' => $size40->product_color_id, 'size' => '41', 'stock' => 10, 'reserved' => 0]);

    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $size40->id, 'quantity' => 1]);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $size41->id, 'quantity' => 2]);
    $item = $user->cart->items()->where('variant_id', $size40->id)->sole();

    $this->actingAs($user)->patch("/carrinho/itens/{$item->id}", ['quantity' => 3])->assertSessionHasNoErrors();
    expect($item->fresh()->quantity)->toBe(3);

    $this->actingAs($user)->patch("/carrinho/itens/{$item->id}", ['variant_id' => $size41->id])->assertSessionHasNoErrors();
    expect($user->cart->items()->pluck('quantity', 'variant_id')->all())->toBe([$size41->id => 5]);
});

it('removes items and moves them to the wishlist', function () {
    $user = User::factory()->create();
    $keep = cartVariant();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $keep->id, 'quantity' => 1]);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1]);
    [$first, $second] = $user->cart->items()->orderBy('id')->get()->all();

    $this->actingAs($user)->post("/carrinho/itens/{$first->id}/favoritos")->assertSessionHas('success');
    $this->actingAs($user)->delete("/carrinho/itens/{$second->id}");

    expect($user->cart->items()->count())->toBe(0)
        ->and($user->wishlists()->pluck('product_id')->all())->toBe([$keep->color->product_id]);
});

it('never lets a customer touch another cart', function () {
    $owner = User::factory()->create();
    $this->actingAs($owner)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1]);
    $item = $owner->cart->items()->sole();

    $intruder = User::factory()->create();
    $this->actingAs($intruder)->patch("/carrinho/itens/{$item->id}", ['quantity' => 2])->assertNotFound();
    $this->actingAs($intruder)->delete("/carrinho/itens/{$item->id}")->assertNotFound();

    expect($item->fresh()->quantity)->toBe(1);
});

it('merges the guest cart into the customer cart on login', function () {
    $user = User::factory()->create();
    $shared = cartVariant(stock: 4);
    $other = cartVariant();
    $customerCart = Cart::query()->create(['user_id' => $user->id]);
    $customerCart->items()->create(['variant_id' => $shared->id, 'quantity' => 2, 'unit_price_cents' => 20000]);

    $token = guestCart($this, $shared, 3);
    $this->withCookie(CartService::COOKIE, $token)->post('/carrinho/itens', ['variant_id' => $other->id, 'quantity' => 1]);
    $this->withCookie(CartService::COOKIE, $token)->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect($customerCart->items()->pluck('quantity', 'variant_id')->all())->toEqual([$shared->id => 4, $other->id => 1]) // capped by stock
        ->and(Cart::query()->where('token', $token)->exists())->toBeFalse();
});

it('shares a light cart summary for the header and mini-cart', function () {
    $token = guestCart($this, cartVariant(priceCents: 15000), 2);

    $this->withCookie(CartService::COOKIE, $token)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('cart.count', 2)
        ->where('cart.subtotal', 'R$ 300,00'));
});

// --- Price and stock changes

it('flags price changes and adjusts quantities to the stock, once', function () {
    $user = User::factory()->create();
    $variant = cartVariant(stock: 5);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => 4]);

    $variant->color->update(['sale_price_cents' => 15000]);
    $variant->update(['stock' => 2]);

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->component('Store/Cart')
        ->where('summary.items.0.quantity', 2)
        ->where('summary.items.0.notices', [
            'Ajustamos a quantidade para 2, o disponível no momento.',
            'O preço mudou de R$ 200,00 para R$ 150,00.',
        ])
        ->where('summary.totals.subtotal', 'R$ 300,00'));

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page->where('summary.items.0.notices', []));
});

it('keeps sold-out lines out of the totals and blocks checkout', function () {
    $user = User::factory()->create();
    $soldOut = cartVariant(priceCents: 30000);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $soldOut->id, 'quantity' => 1]);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(priceCents: 10000)->id, 'quantity' => 1]);
    $soldOut->update(['stock' => 0]);

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.has_unavailable', true)
        ->where('summary.items.0.available', false)
        ->where('summary.totals.subtotal', 'R$ 100,00'));
});

// --- Coupons, validated on the server

it('applies a percent coupon and recalculates the totals', function () {
    $user = User::factory()->create();
    makeCoupon(['code' => 'DEZ']);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1]);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => ' dez '])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', 'Cupom aplicado: 10% de desconto.');

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.coupon.code', 'DEZ')
        ->where('summary.totals.discount', 'R$ 20,00')
        ->where('summary.totals.total', 'R$ 180,00')
        ->where('summary.totals.pix', 'R$ 171,00')); // 5% off (subtotal − coupon), never the shipping
});

it('explains why a coupon does not apply', function (array $coupon, string $message) {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(priceCents: 10000)->id, 'quantity' => 1]);
    makeCoupon(['code' => 'TESTE', ...$coupon]);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'TESTE'])->assertSessionHasErrors(['code' => $message]);

    expect($user->cart->fresh()->coupon_code)->toBeNull();
})->with([
    'unknown' => [fn () => ['is_active' => false], 'Cupom não encontrado. Confira o código.'],
    'not started' => [fn () => ['starts_at' => now()->addDay()], 'Este cupom ainda não está valendo.'],
    'expired' => [fn () => ['ends_at' => now()->subDay()], 'Este cupom expirou.'],
    'sold out' => [fn () => ['max_uses' => 1, 'used_count' => 1], 'Este cupom esgotou.'],
    'minimum' => [fn () => ['min_order_cents' => 15000], 'Este cupom vale para compras a partir de R$ 150,00.'],
    'other brand' => [fn () => ['restrictions' => ['brands' => [999999]]], 'Este cupom não vale para os produtos do seu carrinho.'],
]);

it('limits first-purchase and single-use coupons', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1]);
    makeCoupon(['code' => 'PRIMEIRA', 'first_purchase_only' => true]);
    $once = makeCoupon(['code' => 'UMAVEZ', 'uses_per_user' => 1]);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'PRIMEIRA'])->assertSessionHasNoErrors();

    $order = paidOrder($user);
    CouponRedemption::query()->create(['coupon_id' => $once->id, 'user_id' => $user->id, 'order_id' => $order->id]);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'PRIMEIRA'])
        ->assertSessionHasErrors(['code' => 'Este cupom vale só para a primeira compra.']);
    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'UMAVEZ'])
        ->assertSessionHasErrors(['code' => 'Você já usou este cupom.']);
});

it('counts unpaid orders against coupon limits', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant()->id, 'quantity' => 1]);
    makeCoupon(['code' => 'UMAVEZ', 'uses_per_user' => 1]);
    makeCoupon(['code' => 'ULTIMO', 'max_uses' => 1, 'used_count' => 0]);
    $mine = paidOrder($user);
    $mine->update(['status' => OrderStatus::PendingPayment, 'coupon_code' => 'UMAVEZ']);
    paidOrder(User::factory()->create())->update(['status' => OrderStatus::PendingPayment, 'coupon_code' => 'ULTIMO']);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'UMAVEZ'])
        ->assertSessionHasErrors(['code' => 'Você já usou este cupom.']);
    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'ULTIMO'])
        ->assertSessionHasErrors(['code' => 'Este cupom esgotou.']);

    $mine->update(['status' => OrderStatus::Canceled]); // expired Pix frees the coupon again
    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'UMAVEZ'])->assertSessionHasNoErrors();
});

it('asks guests to sign in for account-bound coupons', function () {
    makeCoupon(['code' => 'PRIMEIRA', 'first_purchase_only' => true]);
    $token = guestCart($this, cartVariant());

    $this->withCookie(CartService::COOKIE, $token)->post('/carrinho/cupom', ['code' => 'PRIMEIRA'])
        ->assertSessionHasErrors(['code' => 'Entre na sua conta para usar este cupom.']);
});

it('discounts only the products a restricted coupon covers', function () {
    $user = User::factory()->create();
    $covered = cartVariant(priceCents: 10000);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $covered->id, 'quantity' => 1]);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(priceCents: 30000)->id, 'quantity' => 1]);
    makeCoupon(['code' => 'MARCA', 'value' => 20, 'restrictions' => ['brands' => [$covered->color->product->brand_id]]]);

    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'MARCA'])->assertSessionHasNoErrors();

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page->where('summary.totals.discount', 'R$ 20,00'));
});

it('drops a coupon that stopped applying and says why', function () {
    $user = User::factory()->create();
    $variant = cartVariant(priceCents: 10000);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => 2]);
    makeCoupon(['code' => 'MINIMO', 'min_order_cents' => 15000]);
    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'MINIMO'])->assertSessionHasNoErrors();

    $item = $user->cart->items()->sole();
    $this->actingAs($user)->patch("/carrinho/itens/{$item->id}", ['quantity' => 1]);

    $this->actingAs($user)->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.coupon', null)
        ->where('summary.coupon_notice', 'Cupom MINIMO removido. Este cupom vale para compras a partir de R$ 150,00.'));
    expect($user->cart->fresh()->coupon_code)->toBeNull();
});

// --- Shipping in the cart (contingency table: RJ = PAC R$ 24,90 / SEDEX R$ 39,90)

it('quotes shipping for the cart and totals with the chosen service', function () {
    config(['services.melhorenvio.token' => null]);
    $user = User::factory()->create();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(priceCents: 10000)->id, 'quantity' => 1]);

    $this->actingAs($user)->post('/carrinho/frete', ['cep' => '20040-020'])
        ->assertSessionHasNoErrors()
        ->assertCookie('cep', '20040020');

    $this->actingAs($user)->withCookie('cep', '20040020')->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.cep', '20040020')
        ->where('summary.shipping.selected', 'pac')
        ->where('summary.totals.shipping', 'R$ 24,90')
        ->where('summary.totals.total', 'R$ 124,90')
        ->where('summary.totals.pix', 'R$ 119,90')
        ->where('summary.free_shipping.remaining', 'R$ 199,00'));

    $this->actingAs($user)->post('/carrinho/frete', ['cep' => '20040020', 'service' => 'sedex']);

    $this->actingAs($user)->withCookie('cep', '20040020')->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.shipping.selected', 'sedex')
        ->where('summary.totals.shipping', 'R$ 39,90'));
});

it('makes PAC free with a free-shipping coupon', function () {
    config(['services.melhorenvio.token' => null]);
    $user = User::factory()->create();
    makeCoupon(['code' => 'FRETEGRATIS', 'type' => CouponType::FreeShipping, 'value' => 0]);
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => cartVariant(priceCents: 10000)->id, 'quantity' => 1]);
    $this->actingAs($user)->post('/carrinho/cupom', ['code' => 'FRETEGRATIS'])->assertSessionHasNoErrors();

    $this->actingAs($user)->withCookie('cep', '20040020')->get('/carrinho')->assertInertia(fn (Assert $page) => $page
        ->where('summary.coupon.label', 'Frete grátis no PAC')
        ->where('summary.totals.shipping', 'Grátis')
        ->where('summary.totals.total', 'R$ 100,00')
        ->where('summary.free_shipping', null));
});
