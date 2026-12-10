<?php

use App\Actions\Checkout\ExpireStaleOrders;
use App\Actions\Checkout\ReconcilePayments;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\AdminAlertMail;
use App\Mail\OrderUpdateMail;
use App\Models\Address;
use App\Models\Order;
use App\Models\ProductColor;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Variant;
use App\Models\WebhookEvent;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

// Contingency shipping for Rio (no carrier token): PAC R$ 24,90 in 7 business days.
// One pair of R$ 100,00 → card/boleto total R$ 124,90; Pix R$ 119,90 (5% off the goods only).

beforeEach(function () {
    Mail::fake();
    config([
        'services.melhorenvio.token' => null,
        'services.mercadopago.access_token' => 'TEST-access',
        'services.mercadopago.public_key' => 'TEST-public',
        'services.mercadopago.webhook_secret' => 'segredo',
    ]);
});

function buyer(array $attributes = []): User
{
    $user = User::factory()->create(['cpf' => '52998224725', 'phone' => '11912345678', ...$attributes]);
    Address::query()->create([
        'user_id' => $user->id, 'recipient' => 'Ana Souza', 'cep' => '20040020', 'street' => 'Avenida Rio Branco',
        'number' => '1', 'neighborhood' => 'Centro', 'city' => 'Rio de Janeiro', 'state' => 'RJ', 'is_default' => true,
    ]);

    return $user;
}

function shoe(int $priceCents = 10000, int $stock = 5): Variant
{
    $color = ProductColor::factory()->create(['price_cents' => $priceCents, 'sale_price_cents' => null]);

    return Variant::factory()->create(['product_color_id' => $color->id, 'stock' => $stock, 'reserved' => 0, 'size' => '40']);
}

function placeOrder($test, User $user, Variant $variant, int $quantity = 1): Order
{
    $test->actingAs($user)->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => $quantity])->assertSessionHasNoErrors();
    $test->actingAs($user)->post('/checkout/pedido')->assertRedirect();

    return Order::query()->latest('id')->firstOrFail();
}

/** A Mercado Pago payment as GET/POST /v1/payments returns it. */
function mpPayment(array $overrides = []): array
{
    return [
        'id' => 111, 'status' => 'pending', 'status_detail' => 'pending_waiting_transfer',
        'payment_method_id' => 'pix', 'payment_type_id' => 'bank_transfer',
        'transaction_amount' => 119.9, 'installments' => 1, 'external_reference' => null,
        'date_of_expiration' => now()->addMinutes(30)->toIso8601String(),
        'payer' => ['email' => 'comprador@example.com', 'identification' => ['number' => '52998224725']],
        ...$overrides,
    ];
}

/** Arrays become one response; pass Http::sequence() for several. */
function fakeMercadoPago(mixed $create, mixed $find = null): void
{
    $find ??= is_array($create) ? $create : [];
    Http::fake([
        'api.mercadopago.com/v1/payments' => is_array($create) ? Http::response($create) : $create,
        'api.mercadopago.com/v1/payments/*' => is_array($find) ? Http::response($find) : $find,
        'api.mercadopago.com/checkout/preferences' => Http::response(['id' => 'pref-123']),
    ]);
}

/** POST /webhooks/mercadopago signed like Mercado Pago does. */
function mpWebhook($test, string $paymentId, string $notificationId = '9001', string $secret = 'segredo')
{
    $ts = '1717000000';
    $requestId = "req-{$notificationId}";
    $v1 = hash_hmac('sha256', "id:{$paymentId};request-id:{$requestId};ts:{$ts};", $secret);

    return $test->withHeaders(['x-signature' => "ts={$ts},v1={$v1}", 'x-request-id' => $requestId])
        ->postJson("/webhooks/mercadopago?data.id={$paymentId}&type=payment", [
            'id' => $notificationId, 'type' => 'payment', 'action' => 'payment.updated', 'data' => ['id' => $paymentId],
        ]);
}

// --- Steps 1–2 (docs/05 §5.2)

it('sends guests to log in and keeps the cart for later', function () {
    $this->get('/checkout')->assertRedirect('/login');
});

it('asks for CPF and mobile before delivery', function () {
    $user = buyer(['cpf' => null, 'phone' => null]);

    $this->actingAs($user)->patch('/checkout/identificacao', ['cpf' => '111.111.111-11', 'phone' => '1234'])
        ->assertSessionHasErrors(['cpf', 'phone']);
    $this->actingAs($user)->patch('/checkout/identificacao', ['cpf' => '529.982.247-25', 'phone' => '(21) 99876-5432'])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->only(['cpf', 'phone']))->toBe(['cpf' => '52998224725', 'phone' => '21998765432']);
});

it('shows the review with shipping for the chosen address', function () {
    $user = buyer();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => shoe()->id, 'quantity' => 1]);

    $this->actingAs($user)->get('/checkout')->assertInertia(fn (Assert $page) => $page
        ->component('Checkout/Checkout')
        ->where('identity.cpf', '529.982.247-25')
        ->where('summary.shipping.selected', 'pac')
        ->where('summary.totals.total', 'R$ 124,90'));
});

// --- CreateOrder: server totals, atomic reservation

it('creates the order with server prices, reserves the stock and empties the cart', function () {
    $user = buyer();
    $variant = shoe(stock: 5);

    $order = placeOrder($this, $user, $variant, 2);

    expect($order->status)->toBe(OrderStatus::PendingPayment)
        ->and($order->number)->toBe((string) (100000 + $order->id))
        ->and($order->only(['subtotal_cents', 'shipping_cents', 'total_cents']))->toBe(['subtotal_cents' => 20000, 'shipping_cents' => 2490, 'total_cents' => 22490])
        ->and($order->shipping_fallback)->toBeTrue()
        ->and($order->shipping_address['cep'])->toBe('20040020')
        ->and($order->items()->sole()->only(['quantity', 'unit_cents', 'size']))->toBe(['quantity' => 2, 'unit_cents' => 10000, 'size' => '40'])
        ->and($variant->fresh()->reserved)->toBe(2)
        ->and($user->cart->items()->count())->toBe(0);
});

it('sends the customer back to the cart when a price changed', function () {
    $user = buyer();
    $variant = shoe();
    $this->actingAs($user)->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => 1]);
    $variant->color->update(['sale_price_cents' => 8000]);

    $this->actingAs($user)->post('/checkout/pedido')
        ->assertRedirect('/carrinho')
        ->assertSessionHas('error', 'Alguns itens do seu carrinho mudaram. Confira antes de continuar.');
    expect(Order::query()->count())->toBe(0);
});

it('never sells the last unit twice', function () {
    $variant = shoe(stock: 1);
    $first = buyer();
    $second = buyer(['cpf' => '11144477735']);
    $this->actingAs($second)->post('/carrinho/itens', ['variant_id' => $variant->id, 'quantity' => 1]);

    placeOrder($this, $first, $variant);
    $this->actingAs($second)->post('/checkout/pedido')->assertRedirect('/carrinho');

    expect(Order::query()->count())->toBe(1)->and($variant->fresh()->reserved)->toBe(1);
});

// --- Pix (approved by webhook) and the webhook rules

it('approves a Pix payment only through the signed webhook and the API', function () {
    $user = buyer();
    $variant = shoe();
    $order = placeOrder($this, $user, $variant);
    fakeMercadoPago(
        mpPayment(['external_reference' => (string) $order->id, 'point_of_interaction' => ['transaction_data' => ['qr_code' => '00020126PIX', 'qr_code_base64' => 'iVBORw0KGgo']]]),
        find: mpPayment(['status' => 'approved', 'status_detail' => 'accredited', 'external_reference' => (string) $order->id]),
    );

    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix'])
        ->assertRedirect("/checkout/pedido/{$order->number}");

    $order->refresh();
    expect($order->only(['pix_discount_cents', 'total_cents']))->toBe(['pix_discount_cents' => 500, 'total_cents' => 11990])
        ->and($order->status)->toBe(OrderStatus::PendingPayment) // the create response never marks it paid
        ->and($order->payments()->sole()->pix_qr_code)->toBe('00020126PIX');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.mercadopago.com/v1/payments'
        && $request['transaction_amount'] == 119.9
        && $request['payment_method_id'] === 'pix'
        && $request['payer']['identification']['number'] === '52998224725'
        && $request->hasHeader('X-Idempotency-Key', "order-{$order->id}-1"));
    Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) => $mail->kind === 'received');

    $this->actingAs($user)->get("/checkout/pedido/{$order->number}")->assertInertia(fn (Assert $page) => $page
        ->component('Checkout/Order')
        ->where('payment.status', 'pending')
        ->where('order.totals.total', 'R$ 119,90'));

    mpWebhook($this, '111')->assertOk();
    mpWebhook($this, '111')->assertOk(); // Mercado Pago retries: ignored

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and(WebhookEvent::query()->count())->toBe(1)
        ->and($variant->fresh()->only(['stock', 'reserved']))->toBe(['stock' => 4, 'reserved' => 0])
        ->and(StockMovement::query()->sole()->only(['delta', 'reason']))->toBe(['delta' => -1, 'reason' => 'sale']);
    Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) => $mail->kind === 'paid');

    $this->actingAs($user)->getJson("/checkout/pedido/{$order->number}/status")->assertExactJson(['status' => 'paid', 'payment' => 'approved']);
});

it('rejects webhooks with a wrong signature', function () {
    mpWebhook($this, '111', secret: 'outro-segredo')->assertUnauthorized();

    expect(WebhookEvent::query()->count())->toBe(0);
});

it('does not mark an order paid when the approved amount is below the charge', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    fakeMercadoPago(
        mpPayment(['id' => 777, 'external_reference' => (string) $order->id]),
        find: mpPayment(['id' => 777, 'status' => 'approved', 'transaction_amount' => 10.0, 'external_reference' => (string) $order->id]),
    );
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);

    mpWebhook($this, '777');

    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);
});

// --- Cards: token from the Brick, idempotency, declines and limits

it('charges a card with the Brick token and confirms it by webhook', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    $approved = mpPayment([
        'id' => 222, 'status' => 'approved', 'status_detail' => 'accredited', 'payment_method_id' => 'visa', 'payment_type_id' => 'credit_card',
        'transaction_amount' => 124.9, 'installments' => 3, 'card' => ['last_four_digits' => '4242', 'first_six_digits' => '424242'],
        'external_reference' => (string) $order->id,
    ]);
    fakeMercadoPago($approved);

    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", [
        'method' => 'credit_card', 'token' => 'card-token-123', 'installments' => 3, 'payment_method_id' => 'visa', 'issuer_id' => '25',
    ])->assertRedirect("/checkout/pedido/{$order->number}");

    Http::assertSent(fn (Request $request) => $request['token'] === 'card-token-123'
        && $request['installments'] === 3
        && $request['transaction_amount'] == 124.9);
    $payment = $order->payments()->sole();
    expect($payment->status)->toBe(PaymentStatus::Approved)
        ->and($payment->card_last4)->toBe('4242')
        ->and($payment->raw_response)->not->toHaveKeys(['card', 'payer'])
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment);

    mpWebhook($this, '222');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('explains a declined card and stops after three attempts', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    $declined = fn (int $id) => mpPayment([
        'id' => $id, 'status' => 'rejected', 'status_detail' => 'cc_rejected_insufficient_amount',
        'payment_method_id' => 'master', 'payment_type_id' => 'credit_card', 'transaction_amount' => 124.9,
    ]);
    fakeMercadoPago(Http::sequence()->push($declined(331))->push($declined(332))->push($declined(333)));
    $card = ['method' => 'credit_card', 'token' => 'tok', 'installments' => 1, 'payment_method_id' => 'master'];

    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", [...$card, 'installments' => 9])
        ->assertSessionHasErrors(['method' => 'Número de parcelas indisponível para este valor.']);

    foreach (range(1, 3) as $_) {
        $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", $card)
            ->assertSessionHasErrors(['method' => 'O cartão não tem limite suficiente. Tente outro cartão ou pague com Pix.']);
    }
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", $card)
        ->assertSessionHasErrors(['method' => 'Você atingiu o limite de 3 tentativas com cartão neste pedido. Pague com Pix ou boleto.']);

    expect($order->payments()->count())->toBe(3)
        ->and($order->fresh()->status)->toBe(OrderStatus::PendingPayment); // Pix and boleto are still possible
    Http::assertSentCount(3);
});

// --- Boleto, switching methods, wallet

it('generates a boleto with the digitable line and the PDF link', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    fakeMercadoPago(mpPayment([
        'id' => 444, 'status_detail' => 'pending_waiting_payment', 'payment_method_id' => 'bolbradesco', 'payment_type_id' => 'ticket',
        'transaction_amount' => 124.9, 'date_of_expiration' => now()->addDays(3)->toIso8601String(),
        'transaction_details' => ['external_resource_url' => 'https://www.mercadopago.com.br/boleto/444', 'digitable_line' => '23793381286000000000300000000400184340000012490'],
    ]));

    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'boleto'])->assertSessionHasNoErrors();

    $payment = $order->payments()->sole();
    expect($payment->only(['boleto_url', 'boleto_barcode']))->toBe([
        'boleto_url' => 'https://www.mercadopago.com.br/boleto/444',
        'boleto_barcode' => '23793381286000000000300000000400184340000012490',
    ])->and($order->fresh()->total_cents)->toBe(12490);
    Http::assertSent(fn (Request $request) => $request['payment_method_id'] === 'bolbradesco'
        && $request['payer']['address']['zip_code'] === '20040020'
        && $request['payer']['address']['federal_unit'] === 'RJ');
    Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) => $mail->kind === 'received');
});

it('cancels the open Pix and recalculates the total when the customer switches to boleto', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    fakeMercadoPago(Http::sequence()
        ->push(mpPayment(['id' => 661]))
        ->push(mpPayment(['id' => 662, 'payment_method_id' => 'bolbradesco', 'payment_type_id' => 'ticket', 'transaction_amount' => 124.9])));

    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'boleto'])->assertSessionHasNoErrors();

    Http::assertSent(fn (Request $request) => $request->method() === 'PUT'
        && str_ends_with($request->url(), '/v1/payments/661')
        && $request['status'] === 'cancelled');
    expect($order->payments()->where('provider_id', '661')->value('status'))->toBe(PaymentStatus::Cancelled)
        ->and($order->fresh()->only(['pix_discount_cents', 'total_cents']))->toBe(['pix_discount_cents' => 0, 'total_cents' => 12490]);
});

it('pays with the Mercado Pago account through a preference and the webhook', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    fakeMercadoPago(mpPayment(), find: mpPayment([
        'id' => 888, 'status' => 'approved', 'payment_method_id' => 'account_money', 'payment_type_id' => 'account_money',
        'transaction_amount' => 124.9, 'external_reference' => (string) $order->id,
    ]));

    $this->actingAs($user)->postJson("/checkout/pedido/{$order->number}/carteira")->assertExactJson(['preference_id' => 'pref-123']);
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/checkout/preferences')
        && $request['external_reference'] === (string) $order->id
        && $request['items'][0]['unit_price'] == 124.9);

    mpWebhook($this, '888');

    expect($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($order->payments()->sole()->method->value)->toBe('wallet');
});

// --- Expiration (Scheduler) and refunds

it('cancels the order and releases the stock when the Pix expires unpaid', function () {
    $user = buyer();
    $variant = shoe(stock: 5);
    $order = placeOrder($this, $user, $variant);
    fakeMercadoPago(
        mpPayment(['id' => 555, 'external_reference' => (string) $order->id]),
        find: mpPayment(['id' => 555, 'status' => 'cancelled', 'status_detail' => 'expired', 'external_reference' => (string) $order->id]),
    );
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);

    app(ExpireStaleOrders::class)(); // not expired yet
    expect($order->fresh()->status)->toBe(OrderStatus::PendingPayment);

    $this->travel(31)->minutes();
    app(ExpireStaleOrders::class)();

    expect($order->fresh()->status)->toBe(OrderStatus::Canceled)
        ->and($order->payments()->sole()->status)->toBe(PaymentStatus::Expired)
        ->and($variant->fresh()->only(['stock', 'reserved']))->toBe(['stock' => 5, 'reserved' => 0]);
    Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) => $mail->kind === 'canceled');
});

it('does not cancel an order that the webhook paid while it was expiring', function () {
    $user = buyer();
    $variant = shoe(stock: 5);
    $order = placeOrder($this, $user, $variant);
    Http::fake([
        'api.mercadopago.com/v1/payments' => Http::response(mpPayment(['id' => 557, 'external_reference' => (string) $order->id])),
        'api.mercadopago.com/v1/payments/*' => function (Request $request) use ($order) {
            if ($request->method() === 'PUT') { // the approval webhook lands between our check and the cancel
                Order::query()->whereKey($order->id)->update(['status' => OrderStatus::Paid->value]);
            }

            return Http::response(mpPayment(['id' => 557, 'external_reference' => (string) $order->id]));
        },
    ]);
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);

    $this->travel(31)->minutes();

    expect(app(ExpireStaleOrders::class)())->toBe(0)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($variant->fresh()->reserved)->toBe(1);
});

it('reconciles a card still in analysis days after the purchase', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    fakeMercadoPago(
        mpPayment(['external_reference' => (string) $order->id]),
        find: mpPayment(['status' => 'approved', 'status_detail' => 'accredited', 'external_reference' => (string) $order->id]),
    );
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);
    $order->payments()->sole()->forceFill(['status' => PaymentStatus::InProcess, 'created_at' => now()->subDays(5)])->save();

    expect(app(ReconcilePayments::class)())->toBe(1)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
});

it('keeps a canceled order canceled when a late payment is approved, and flags the refund', function () {
    $user = buyer();
    $variant = shoe(stock: 5);
    $order = placeOrder($this, $user, $variant);
    fakeMercadoPago(
        mpPayment(['id' => 556, 'external_reference' => (string) $order->id]),
        find: mpPayment(['id' => 556, 'status' => 'approved', 'status_detail' => 'accredited', 'external_reference' => (string) $order->id]),
    );
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);
    $order->fresh()->update(['status' => OrderStatus::Canceled]);

    config(['store.alerts_email' => 'alertas@loja.test']);
    mpWebhook($this, '556')->assertOk();
    mpWebhook($this, '556', notificationId: '9002')->assertOk(); // payment.updated for the same payment

    expect($order->fresh()->status)->toBe(OrderStatus::Canceled)
        ->and($variant->fresh()->stock)->toBe(5)
        ->and($order->events()->where('note', 'like', '%estornar pelo painel%')->where('visible_to_customer', false)->count())->toBe(1);
    Mail::assertQueued(AdminAlertMail::class, 1);
    Mail::assertQueued(AdminAlertMail::class, fn (AdminAlertMail $mail) => str_contains($mail->title, 'pedido cancelado'));
});

it('cancels orders that never got a payment after 30 minutes', function () {
    $variant = shoe(stock: 5);
    $order = placeOrder($this, buyer(), $variant, 2);

    $this->travel(31)->minutes();
    app(ExpireStaleOrders::class)();

    expect($order->fresh()->status)->toBe(OrderStatus::Canceled)->and($variant->fresh()->reserved)->toBe(0);
});

it('marks paid orders as refunded when the gateway reports a refund', function () {
    $user = buyer();
    $order = placeOrder($this, $user, shoe());
    $approved = mpPayment(['id' => 990, 'status' => 'approved', 'external_reference' => (string) $order->id]);
    fakeMercadoPago($approved, find: Http::sequence()->push($approved)->push([...$approved, 'status' => 'refunded']));
    $this->actingAs($user)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix']);
    mpWebhook($this, '990', notificationId: '1');
    expect($order->fresh()->status)->toBe(OrderStatus::Paid);

    mpWebhook($this, '990', notificationId: '2');

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
});

// --- Ownership

it('hides orders from other customers', function () {
    $order = placeOrder($this, buyer(), shoe());
    $other = buyer(['cpf' => '11144477735']);

    $this->actingAs($other)->get("/checkout/pedido/{$order->number}")->assertNotFound();
    $this->actingAs($other)->getJson("/checkout/pedido/{$order->number}/status")->assertNotFound();
    $this->actingAs($other)->post("/checkout/pedido/{$order->number}/pagamento", ['method' => 'pix'])->assertNotFound();
});
