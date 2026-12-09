<?php

namespace App\Actions\Checkout;

use App\Data\NormalizedPayment;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Checkout\OrderLifecycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Applies a payment state fetched from the gateway API to our payment and order.
 * Only called with data from PaymentProvider::find() (webhook job, expiration, reconciliation).
 */
class SyncPayment
{
    public function __construct(private OrderLifecycle $lifecycle) {}

    public function __invoke(NormalizedPayment $update): void
    {
        $orderId = Payment::query()->where('provider_id', $update->providerId)->value('order_id') ?? $update->orderId;
        if ($orderId === null) {
            Log::warning('Payment without an order.', ['provider_id' => $update->providerId]);

            return;
        }

        DB::transaction(function () use ($orderId, $update) {
            $order = Order::query()->lockForUpdate()->with('items')->find($orderId);
            if ($order === null) {
                return;
            }

            $payment = $order->payments()->where('provider_id', $update->providerId)->first();
            $expected = $payment->amount_cents ?? $order->total_cents; // what we asked the gateway to charge
            if ($payment === null) {
                $payment = $order->payments()->create($update->toPaymentAttributes()); // Wallet Brick payments
            } else {
                $payment->update($update->toPaymentAttributes());
            }

            match ($update->status) {
                PaymentStatus::Approved => $update->amountCents >= $expected
                    ? $this->lifecycle->markPaid($order, $payment)
                    : Log::warning('Approved amount below the charge; order not marked paid.', ['order' => $order->number, 'expected' => $expected, 'paid' => $update->amountCents]),
                PaymentStatus::Rejected, PaymentStatus::Cancelled, PaymentStatus::Expired => $this->lifecycle->paymentFailed($order, $payment),
                PaymentStatus::Refunded => $this->lifecycle->markRefunded($order),
                PaymentStatus::ChargedBack => $this->lifecycle->flagChargeback($order),
                PaymentStatus::Pending, PaymentStatus::InProcess => null,
            };
        });
    }
}
