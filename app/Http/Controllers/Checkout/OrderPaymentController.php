<?php

namespace App\Http\Controllers\Checkout;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\PayOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Checkout\OrderPayment;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Checkout steps 3–4: pay the order, then Pix/boleto instructions or the confirmation (docs/04). */
class OrderPaymentController extends Controller
{
    public function show(#[CurrentUser] User $user, Order $order, Settings $settings): Response
    {
        abort_unless($order->user_id === $user->id, 404);
        $order->load(['items', 'payments' => fn ($query) => $query->latest('id')]);
        $payment = $order->payments->first();

        $goods = $order->subtotal_cents - $order->discount_cents;
        $cardTotal = $goods + $order->shipping_cents;
        $installments = Money::installments($cardTotal);

        return Inertia::render('Checkout/Order', [
            'order' => [
                'number' => $order->number,
                'status' => $order->status->value,
                'email' => $user->email,
                'items' => $order->items->map(fn (OrderItem $item) => [
                    'id' => $item->id,
                    'name' => $item->product_name,
                    'color' => $item->color_name,
                    'size' => $item->size,
                    'quantity' => $item->quantity,
                    'total' => Money::format($item->unit_cents * $item->quantity),
                    'image' => $item->image_path,
                ])->all(),
                'address' => $order->shipping_address,
                'shipping' => [
                    'label' => $order->shipping_service->label(),
                    'days' => $order->shipping_days,
                    'price' => $order->shipping_cents === 0 ? 'Grátis' : Money::format($order->shipping_cents),
                ],
                'totals' => [
                    'subtotal' => Money::format($order->subtotal_cents),
                    'discount' => $order->discount_cents > 0 ? Money::format($order->discount_cents) : null,
                    'pix_discount' => $order->pix_discount_cents > 0 ? Money::format($order->pix_discount_cents) : null,
                    'total' => Money::format($order->total_cents),
                    'total_cents' => $order->total_cents, // analytics value
                    'card_total' => Money::format($cardTotal),
                    'card_total_cents' => $cardTotal,
                    'pix_total' => Money::format(Money::pixPrice($goods) + $order->shipping_cents),
                    'pix_percent' => $settings->int('pix_discount_percent'),
                    'installments' => $installments['count'],
                    'installment' => Money::format($installments['value_cents']),
                ],
            ],
            'payment' => $payment ? [
                'method' => $payment->method->value,
                'status' => $payment->status->value,
                'pix_qr_code' => $payment->pix_qr_code,
                'pix_qr_base64' => $payment->pix_qr_base64,
                'expires_at' => $payment->expires_at?->toIso8601String(),
                'boleto_url' => $payment->boleto_url,
                'boleto_barcode' => $payment->boleto_barcode,
                'card_last4' => $payment->card_last4,
                'installments' => $payment->installments,
            ] : null,
            'canPay' => $order->status === OrderStatus::PendingPayment
                && ! in_array($payment?->status, [PaymentStatus::Approved, PaymentStatus::InProcess], true),
            'cardAttemptsLeft' => max(0, OrderPayment::MAX_CARD_ATTEMPTS - $order->cardAttempts()),
            'mercadoPago' => [
                'public_key' => config('services.mercadopago.public_key'),
                'payer' => ['email' => $user->email, 'cpf' => $user->cpf],
            ],
        ]);
    }

    public function pay(PayOrderRequest $request, #[CurrentUser] User $user, Order $order, OrderPayment $payments): RedirectResponse
    {
        abort_unless($order->user_id === $user->id, 404);

        $payment = $payments->pay($order, $request->paymentMethod(), $request->card());

        if ($payment->status === PaymentStatus::Rejected) {
            return back()->withErrors(['method' => OrderPayment::declineMessage((string) ($payment->raw_response['status_detail'] ?? ''))]);
        }

        return redirect()->route('checkout.order', $order);
    }

    public function wallet(#[CurrentUser] User $user, Order $order, OrderPayment $payments): JsonResponse
    {
        abort_unless($order->user_id === $user->id, 404);

        return response()->json(['preference_id' => $payments->walletPreference($order)]);
    }

    /** Polled every 5 s by the Pix page (docs/04). Reads our database only. */
    public function status(#[CurrentUser] User $user, Order $order): JsonResponse
    {
        abort_unless($order->user_id === $user->id, 404);

        return response()->json([
            'status' => $order->status->value,
            'payment' => $order->payments()->latest('id')->value('status'),
        ]);
    }
}
