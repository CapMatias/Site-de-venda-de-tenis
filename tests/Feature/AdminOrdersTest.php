<?php

use App\Actions\AfterSales\TrackShipments;
use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Mail\OrderUpdateMail;
use App\Mail\ReturnUpdateMail;
use App\Models\Order;
use App\Models\Refund;
use App\Models\Variant;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
    config([
        'services.shipping.provider' => 'melhorenvio',
        'services.melhorenvio.token' => 'me-token',
        'services.mercadopago.access_token' => 'TEST-access',
    ]);
});

it('lists, filters and shows orders', function () {
    $order = adminOrder();
    adminOrder(OrderStatus::PendingPayment);
    $staff = staffUser('Atendimento');

    asStaff($this, $staff)->get('/admin/pedidos?status=paid')->assertInertia(fn (Assert $page) => $page->component('Admin/Orders/Index')->has('orders.data', 1));
    asStaff($this, $staff)->get('/admin/pedidos?q='.$order->user->email)->assertInertia(fn (Assert $page) => $page->has('orders.data', 1));
    asStaff($this, $staff)->get("/admin/pedidos/{$order->id}")->assertInertia(fn (Assert $page) => $page->component('Admin/Orders/Show')
        ->where('order.number', $order->number)->where('payments.0.provider_id', 'mp-'.$order->id)->where('order.customer.whatsapp', fn ($url) => str_starts_with($url, 'https://wa.me/5511912345678')));
    asStaff($this, $staff)->post("/admin/pedidos/{$order->id}/etiqueta")->assertForbidden();
});

it('buys the label, then ships when the carrier sees the package', function () {
    Http::fake([
        '*/api/v2/me/cart' => Http::response(['id' => 'lbl-9']),
        '*/api/v2/me/shipment/checkout' => Http::response([]),
        '*/api/v2/me/shipment/generate' => Http::response([]),
        '*/api/v2/me/shipment/print' => Http::response(['url' => 'https://melhorenvio.com.br/imprimir/lbl-9']),
        '*/api/v2/me/shipment/tracking' => Http::response(['lbl-9' => ['tracking' => 'BR123', 'posted_at' => now()->toIso8601String()]]),
    ]);
    $order = adminOrder();

    asStaff($this, staffUser('Estoque'))->post("/admin/pedidos/{$order->id}/etiqueta")->assertSessionHas('success');
    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Preparing)->and($order->shipping_label_id)->toBe('lbl-9')->and($order->label_url)->toContain('lbl-9');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/api/v2/me/cart') && $r['service'] === 1 && $r['options']['non_commercial'] === true);

    app(TrackShipments::class)();
    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)->and($order->fresh()->tracking_code)->toBe('BR123');
    Mail::assertQueued(OrderUpdateMail::class, fn ($m) => $m->kind === 'shipped');
});

it('ships with a typed tracking code', function () {
    $order = adminOrder(OrderStatus::Preparing);

    asStaff($this, staffUser('Estoque'))->post("/admin/pedidos/{$order->id}/rastreio", ['tracking_code' => 'qb123456789br'])->assertSessionHas('success');

    expect($order->fresh()->status)->toBe(OrderStatus::Shipped)->and($order->fresh()->tracking_code)->toBe('QB123456789BR');
});

it('cancels pending orders and refunds paid ones only with permission', function () {
    Http::fake([
        'api.mercadopago.com/v1/payments/*/refunds' => Http::response(['id' => 9001]),
        'api.mercadopago.com/v1/payments/*' => Http::response(['id' => 555, 'status' => 'cancelled']),
    ]);

    $pending = adminOrder(OrderStatus::PendingPayment);
    asStaff($this, staffUser('Atendimento'))->post("/admin/pedidos/{$pending->id}/cancelar", ['reason' => 'Pedido duplicado'])->assertSessionHas('success');
    expect($pending->fresh()->status)->toBe(OrderStatus::Canceled);
    Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), "/v1/payments/mp-{$pending->id}"));

    $paid = adminOrder();
    asStaff($this, staffUser('Atendimento'))->post("/admin/pedidos/{$paid->id}/cancelar", ['reason' => 'Cliente desistiu'])->assertForbidden();
    asStaff($this, staffUser('Gerente'))->post("/admin/pedidos/{$paid->id}/cancelar", ['reason' => 'Cliente desistiu'])->assertSessionHas('success');

    expect($paid->fresh()->status)->toBe(OrderStatus::Canceled)
        ->and($paid->items->first()->variant->fresh()->stock)->toBe(6)
        ->and(Refund::query()->sole()->amount_cents)->toBe(10000);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/refunds') && $r->body() === '{}' && $r->header('X-Idempotency-Key') !== []);
});

it('refunds partially and never more than what is left', function () {
    Http::fake(['api.mercadopago.com/v1/payments/*/refunds' => Http::response(['id' => 9002])]);
    $order = adminOrder(OrderStatus::Delivered);
    $manager = staffUser('Gerente');

    asStaff($this, $manager)->post("/admin/pedidos/{$order->id}/estorno", ['amount' => '30.00', 'reason' => 'Brinde não enviado'])->assertSessionHas('success');
    expect($order->fresh()->status)->toBe(OrderStatus::PartiallyRefunded);
    Http::assertSent(fn (Request $r) => (float) $r['amount'] === 30.0);

    asStaff($this, $manager)->post("/admin/pedidos/{$order->id}/estorno", ['amount' => '80.00', 'reason' => 'x'])->assertSessionHasErrors('amount');
    asStaff($this, $manager)->post("/admin/pedidos/{$order->id}/estorno", ['reason' => 'Resto'])->assertSessionHas('success');
    expect($order->fresh()->status)->toBe(OrderStatus::Refunded)->and(Refund::query()->sum('amount_cents'))->toEqual(10000);
});

it('runs an exchange from approval to the new order', function () {
    Http::fake([
        '*/api/v2/me/cart/reverse' => Http::response(['id' => 'rev-7']),
        '*/api/v2/me/shipment/checkout' => Http::response([]),
        '*/api/v2/me/shipment/generate' => Http::response([]),
        '*/api/v2/me/shipment/print' => Http::response(['url' => 'https://melhorenvio.com.br/imprimir/rev-7']),
    ]);
    $order = adminOrder(OrderStatus::Delivered, ['delivered_at' => now()->subDays(20)]);
    $item = $order->items->first();
    $wanted = Variant::factory()->create(['product_color_id' => $item->variant->product_color_id, 'stock' => 3, 'reserved' => 1, 'size' => '41']);
    $return = $order->returnRequests()->create(['type' => 'exchange', 'status' => ReturnStatus::Requested, 'motive' => 'exchange', 'reason' => 'Ficou pequeno']);
    $return->items()->create(['order_item_id' => $item->id, 'quantity' => 1, 'desired_variant_id' => $wanted->id]);

    asStaff($this, staffUser('Estoque'))->post("/admin/trocas/{$return->id}/aprovar")->assertForbidden();
    asStaff($this, staffUser('Atendimento'))->post("/admin/trocas/{$return->id}/aprovar")->assertSessionHas('success');
    expect($return->fresh()->status)->toBe(ReturnStatus::LabelIssued);

    asStaff($this, staffUser('Estoque'))->post("/admin/trocas/{$return->id}/receber")->assertSessionHas('success');
    expect($return->fresh()->status)->toBe(ReturnStatus::Received)->and($item->variant->fresh()->stock)->toBe(6);

    asStaff($this, staffUser('Atendimento'))->post("/admin/trocas/{$return->id}/concluir", ['action' => 'refund'])->assertForbidden();
    asStaff($this, staffUser('Atendimento'))->post("/admin/trocas/{$return->id}/concluir", ['action' => 'exchange'])->assertSessionHas('success');

    $exchange = Order::query()->findOrFail($return->fresh()->new_order_id);
    expect($exchange->status)->toBe(OrderStatus::Paid)
        ->and($exchange->total_cents)->toBe(0)
        ->and($exchange->items->first()->variant_id)->toBe($wanted->id)
        ->and($wanted->fresh()->only(['stock', 'reserved']))->toBe(['stock' => 2, 'reserved' => 0]);
    Mail::assertQueued(ReturnUpdateMail::class, fn ($m) => $m->kind === 'completed');
});

it('refunds a return by what was paid for the pairs, after coupon and Pix discounts', function () {
    Http::fake(['api.mercadopago.com/v1/payments/*/refunds' => Http::response(['id' => 9003])]);
    // 2 pairs of R$ 100: coupon −R$ 20, Pix −R$ 9, shipping R$ 15 → paid R$ 186.
    $order = adminOrder(OrderStatus::Delivered, [
        'delivered_at' => now()->subDays(3), 'subtotal_cents' => 20000, 'discount_cents' => 2000,
        'pix_discount_cents' => 900, 'shipping_cents' => 1500, 'total_cents' => 18600,
    ]);
    $order->items()->create(['variant_id' => null, 'product_name' => 'Outro', 'color_name' => 'Branco', 'size' => '41', 'sku' => 'SKU-B'.$order->id, 'unit_cents' => 10000, 'quantity' => 1]);
    $order->payments()->sole()->update(['amount_cents' => 18600]);
    $return = $order->returnRequests()->create(['type' => 'return', 'status' => ReturnStatus::Received, 'motive' => 'regret', 'reason' => 'Não gostei']);
    $return->items()->create(['order_item_id' => $order->items()->orderBy('id')->first()->id, 'quantity' => 1]);

    $manager = staffUser('Gerente');
    $busy = Cache::lock("return:{$return->id}", 60); // another click is still running
    $busy->get();
    asStaff($this, $manager)->post("/admin/trocas/{$return->id}/concluir", ['action' => 'refund'])->assertSessionHas('error');
    expect(Refund::query()->count())->toBe(0);
    $busy->release();

    asStaff($this, $manager)->post("/admin/trocas/{$return->id}/concluir", ['action' => 'refund'])->assertSessionHas('success');
    asStaff($this, $manager)->post("/admin/trocas/{$return->id}/concluir", ['action' => 'refund'])->assertStatus(422);

    expect(Refund::query()->sole()->amount_cents)->toBe(8550) // R$ 100 × (200 − 20 − 9) / 200
        ->and($order->fresh()->status)->toBe(OrderStatus::PartiallyRefunded)
        ->and($return->fresh()->status)->toBe(ReturnStatus::Completed);
    Http::assertSent(fn (Request $r) => (float) $r['amount'] === 85.5);
});
