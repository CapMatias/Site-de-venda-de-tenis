<?php

use App\Actions\AfterSales\ModerateReview;
use App\Actions\AfterSales\NotifyStockAlerts;
use App\Actions\AfterSales\SendAbandonedCartEmails;
use App\Actions\AfterSales\SendPaymentReminders;
use App\Actions\AfterSales\SendReviewInvites;
use App\Actions\AfterSales\TrackShipments;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Mail\AbandonedCartMail;
use App\Mail\BackInStockMail;
use App\Mail\OrderUpdateMail;
use App\Mail\ReturnUpdateMail;
use App\Models\Cart;
use App\Models\Order;
use App\Models\ProductColor;
use App\Models\Review;
use App\Models\StockAlert;
use App\Models\User;
use App\Models\Variant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
    config(['services.shipping.provider' => 'melhorenvio', 'services.melhorenvio.token' => 'me-token']);
});

function afterSalesVariant(int $stock = 5): Variant
{
    $color = ProductColor::factory()->create(['price_cents' => 10000, 'sale_price_cents' => null]);

    return Variant::factory()->create(['product_color_id' => $color->id, 'stock' => $stock, 'reserved' => 0, 'size' => '40']);
}

/** An order with one pair, by default delivered two days ago. */
function afterSalesOrder(array $attributes = [], ?User $user = null, ?Variant $variant = null): Order
{
    $user ??= User::factory()->create(['cpf' => fake()->unique()->numerify('###########'), 'phone' => '11912345678']);
    $variant ??= afterSalesVariant();
    $order = Order::query()->create([
        'number' => (string) fake()->unique()->numberBetween(200000, 999999),
        'user_id' => $user->id,
        'status' => OrderStatus::Delivered,
        'shipping_address' => ['recipient' => 'Ana Souza', 'cep' => '20040020', 'street' => 'Avenida Rio Branco', 'number' => '1',
            'complement' => null, 'neighborhood' => 'Centro', 'city' => 'Rio de Janeiro', 'state' => 'RJ', 'ibge_code' => null],
        'shipping_service' => 'pac', 'shipping_cents' => 0, 'shipping_days' => 7,
        'subtotal_cents' => 10000, 'total_cents' => 10000,
        'delivered_at' => now()->subDays(2),
        ...$attributes,
    ]);
    $order->items()->create([
        'variant_id' => $variant->id, 'product_name' => 'Tênis Teste', 'color_name' => 'Preto', 'size' => '40',
        'sku' => 'SKU-40', 'unit_cents' => 10000, 'quantity' => 1,
    ]);

    return $order;
}

function fakeReverseLabel(): void
{
    Http::fake([
        '*/api/v2/me/cart/reverse' => Http::response(['id' => 'rev-1']),
        '*/api/v2/me/shipment/checkout' => Http::response([]),
        '*/api/v2/me/shipment/generate' => Http::response([]),
        '*/api/v2/me/shipment/print' => Http::response(['url' => 'https://melhorenvio.com.br/imprimir/rev-1']),
    ]);
}

it('shows the order detail only to its owner', function () {
    $order = afterSalesOrder();
    $order->trackingEvents()->create(['status' => 'in_transit', 'description' => 'Objeto postado', 'happened_at' => now()->subDays(4)]);

    $this->actingAs($order->user)->get("/conta/pedidos/{$order->number}")
        ->assertInertia(fn (Assert $page) => $page->component('Account/OrderShow')
            ->where('order.number', $order->number)
            ->where('canReturn', true)
            ->where('canReview', true)
            ->has('tracking', 1));

    $this->actingAs(User::factory()->create())->get("/conta/pedidos/{$order->number}")->assertNotFound();
    $this->actingAs($order->user)->get('/conta/pedidos')
        ->assertInertia(fn (Assert $page) => $page->component('Account/Orders')->has('orders.data', 1));
});

it('tracks Melhor Envio labels and marks the order delivered', function () {
    $order = afterSalesOrder(['status' => OrderStatus::Shipped, 'delivered_at' => null, 'shipping_label_id' => 'lbl-1']);
    Http::fake(['*/api/v2/me/shipment/tracking' => Http::response(['lbl-1' => [
        'tracking' => 'AA123456789BR',
        'generated_at' => null,
        'posted_at' => now()->subDays(3)->toIso8601String(),
        'delivered_at' => now()->subHour()->toIso8601String(),
    ]])]);

    expect(app(TrackShipments::class)())->toBe(1);

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Delivered)
        ->and($order->tracking_code)->toBe('AA123456789BR')
        ->and($order->delivered_at)->not->toBeNull()
        ->and($order->trackingEvents()->count())->toBe(2);
    Mail::assertQueued(OrderUpdateMail::class, fn ($mail) => $mail->kind === 'delivered');

    // Re-running does not duplicate events nor deliver again.
    expect(app(TrackShipments::class)())->toBe(0)->and($order->trackingEvents()->count())->toBe(2);
});

it('accepts a review with photos only for delivered purchases, then moderation updates the product rating', function () {
    Storage::fake('public');
    $order = afterSalesOrder();
    $productId = $order->items->first()->variant->color->product_id;
    $payload = ['product_id' => $productId, 'rating' => 4, 'title' => 'Muito bom', 'body' => 'Confortável desde o primeiro dia de uso.', 'fit' => null];

    $this->actingAs(User::factory()->create())->post('/conta/avaliacoes', $payload)->assertSessionHasErrors('product_id');

    $this->actingAs($order->user)->post('/conta/avaliacoes', [...$payload, 'photos' => [UploadedFile::fake()->image('pe.jpg', 800, 600)]])
        ->assertSessionHasNoErrors();
    $review = Review::query()->sole();
    expect($review->status)->toBe(ReviewStatus::Pending)->and($review->order_id)->toBe($order->id);
    // path holds the public URL, the same way the product page reads it.
    Storage::disk('public')->assertExists(str_replace('/storage/', '', $review->photos()->sole()->path));

    $this->actingAs($order->user)->post('/conta/avaliacoes', $payload)->assertSessionHasErrors('product_id');

    app(ModerateReview::class)->approve($review);
    expect($review->product->fresh()->rating_count)->toBe(1);
});

it('counts a helpful vote once per session', function () {
    $order = afterSalesOrder();
    $review = Review::query()->create([
        'product_id' => $order->items->first()->variant->color->product_id, 'user_id' => $order->user_id, 'order_id' => $order->id,
        'rating' => 5, 'title' => 'Top', 'body' => 'Gostei muito deste tênis, recomendo.', 'status' => ReviewStatus::Approved,
    ]);

    $this->post("/avaliacoes/{$review->id}/util")->assertRedirect();
    $this->post("/avaliacoes/{$review->id}/util")->assertRedirect();

    expect($review->fresh()->helpful_count)->toBe(1);
});

it('auto-approves returns within the regret window with a reverse label', function () {
    fakeReverseLabel();
    $order = afterSalesOrder();
    $item = $order->items->first();

    $this->actingAs($order->user)->post("/conta/pedidos/{$order->number}/troca", [
        'motive' => 'regret', 'reason' => 'Não ficou como eu esperava.',
        'items' => [['order_item_id' => $item->id, 'quantity' => 1]],
    ])->assertRedirect(route('returns.index'));

    $return = $order->returnRequests()->sole();
    expect($return->status)->toBe(ReturnStatus::LabelIssued)
        ->and($return->reverse_label_id)->toBe('rev-1')
        ->and($return->reverse_label_url)->toBe('https://melhorenvio.com.br/imprimir/rev-1');
    Mail::assertQueued(ReturnUpdateMail::class, fn ($mail) => $mail->kind === 'approved');

    // The same pair cannot be returned twice.
    $this->actingAs($order->user)->post("/conta/pedidos/{$order->number}/troca", [
        'motive' => 'regret', 'reason' => 'De novo.',
        'items' => [['order_item_id' => $item->id, 'quantity' => 1]],
    ])->assertSessionHasErrors('items');
});

it('reserves the new size on exchanges and waits for the team outside the regret window', function () {
    Http::fake();
    $order = afterSalesOrder(['delivered_at' => now()->subDays(10)]);
    $item = $order->items->first();
    $wanted = Variant::factory()->create(['product_color_id' => $item->variant->product_color_id, 'stock' => 2, 'reserved' => 0, 'size' => '41']);

    $this->actingAs($order->user)->post("/conta/pedidos/{$order->number}/troca", [
        'motive' => 'exchange', 'reason' => 'Ficou pequeno.',
        'items' => [['order_item_id' => $item->id, 'quantity' => 1, 'desired_variant_id' => $wanted->id]],
    ])->assertRedirect(route('returns.index'));

    expect($order->returnRequests()->sole()->status)->toBe(ReturnStatus::Requested)
        ->and($wanted->fresh()->reserved)->toBe(1);
    Http::assertNothingSent();
});

it('enforces return deadlines per motive', function () {
    $order = afterSalesOrder(['delivered_at' => now()->subDays(40)]);
    $line = [['order_item_id' => $order->items->first()->id, 'quantity' => 1]];

    $this->actingAs($order->user)->post("/conta/pedidos/{$order->number}/troca", ['motive' => 'regret', 'reason' => 'Desisti.', 'items' => $line])
        ->assertSessionHasErrors('motive');
    $this->actingAs($order->user)->post("/conta/pedidos/{$order->number}/troca", ['motive' => 'defect', 'reason' => 'Sola descolou.', 'items' => $line])
        ->assertSessionHasNoErrors();
});

it('sends back-in-stock alerts once', function () {
    $variant = afterSalesVariant(stock: 3);
    StockAlert::query()->create(['variant_id' => $variant->id, 'email' => 'fa@example.com']);

    expect(app(NotifyStockAlerts::class)())->toBe(1)
        ->and(app(NotifyStockAlerts::class)())->toBe(0);
    Mail::assertQueued(BackInStockMail::class, 1);
});

it('sends abandoned cart e-mails only with opt-in, after 1 h and 24 h', function () {
    $variant = afterSalesVariant();
    foreach ([true, false] as $optIn) {
        $user = User::factory()->create(['marketing_opt_in' => $optIn]);
        $cart = Cart::query()->create(['user_id' => $user->id, 'last_activity_at' => now()->subHours(2)]);
        $cart->items()->create(['variant_id' => $variant->id, 'quantity' => 1, 'unit_price_cents' => 10000]);
    }

    expect(app(SendAbandonedCartEmails::class)())->toBe(1)
        ->and(app(SendAbandonedCartEmails::class)())->toBe(0);

    $this->travel(1)->day();
    expect(app(SendAbandonedCartEmails::class)())->toBe(1);
    Mail::assertQueued(AbandonedCartMail::class, 2);
});

it('never sends both abandoned cart e-mails in the same run', function () {
    $cart = Cart::query()->create(['user_id' => User::factory()->create(['marketing_opt_in' => true])->id, 'last_activity_at' => now()->subDays(2)]);
    $cart->items()->create(['variant_id' => afterSalesVariant()->id, 'quantity' => 1, 'unit_price_cents' => 10000]);

    expect(app(SendAbandonedCartEmails::class)())->toBe(1)
        ->and($cart->fresh()->abandoned_emails)->toBe(1);
});

it('reminds about open Pix payments once', function () {
    $order = afterSalesOrder(['status' => OrderStatus::PendingPayment, 'delivered_at' => null]);
    $payment = $order->payments()->create([
        'provider' => 'mercadopago', 'provider_id' => '111', 'method' => PaymentMethod::Pix, 'status' => PaymentStatus::Pending,
        'amount_cents' => 10000, 'installments' => 1, 'expires_at' => now()->addMinutes(5),
    ]);
    $payment->forceFill(['created_at' => now()->subMinutes(25)])->save();

    expect(app(SendPaymentReminders::class)())->toBe(1)
        ->and(app(SendPaymentReminders::class)())->toBe(0);
    Mail::assertQueued(OrderUpdateMail::class, fn ($mail) => $mail->kind === 'pix_reminder');
});

it('invites delivered customers to review after a week', function () {
    afterSalesOrder(['delivered_at' => now()->subDays(8)]);
    afterSalesOrder(['delivered_at' => now()->subDays(3)]);

    expect(app(SendReviewInvites::class)())->toBe(1)
        ->and(app(SendReviewInvites::class)())->toBe(0);
});

it('unsubscribes from marketing only through a signed link', function () {
    $user = User::factory()->create(['marketing_opt_in' => true]);

    $this->get("/descadastrar/{$user->id}")->assertForbidden();
    $this->get(URL::signedRoute('marketing.unsubscribe', $user))->assertRedirect(route('home'));

    expect($user->fresh()->marketing_opt_in)->toBeFalse();
});
