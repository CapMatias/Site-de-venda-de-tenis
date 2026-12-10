<?php

namespace App\Actions\Checkout;

use App\Contracts\PaymentProvider;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Checkout\OrderLifecycle;
use App\Services\Settings;
use Throwable;

/**
 * Every 10 min (docs/04): unpaid orders whose Pix expired (> 30 min), boleto is past due (+1 business
 * day) or that never got a payment are checked with the gateway and, if still unpaid, canceled.
 */
class ExpireStaleOrders
{
    public function __construct(
        private PaymentProvider $provider,
        private SyncPayment $sync,
        private OrderLifecycle $lifecycle,
        private Settings $settings,
    ) {}

    public function __invoke(): int
    {
        $canceled = 0;
        $minutes = $this->settings->int('pix_expires_minutes');

        Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->where('created_at', '<', now()->subMinutes($minutes))
            ->with(['items', 'payments' => fn ($query) => $query->latest('id')])
            ->eachById(function (Order $order) use (&$canceled) {
                try {
                    if ($this->expire($order)) {
                        $canceled++;
                    }
                } catch (Throwable $e) {
                    report($e); // try again on the next run
                }
            });

        return $canceled;
    }

    private function expire(Order $order): bool
    {
        $payment = $order->payments->first();

        if ($payment?->provider_id !== null) {
            if (! $this->overdue($payment)) {
                return false;
            }
            // Never cancel without asking the gateway: it may have been paid.
            ($this->sync)($this->provider->find($payment->provider_id));
            if ($order->refresh()->status !== OrderStatus::PendingPayment) {
                return false;
            }
            if ($payment->refresh()->status === PaymentStatus::Pending) {
                rescue(fn () => $this->provider->cancel((string) $payment->provider_id));
            }
        }

        $this->lifecycle->cancel($order, 'Prazo de pagamento esgotado.');

        return $order->status === OrderStatus::Canceled;
    }

    private function overdue(Payment $payment): bool
    {
        return match ($payment->method) {
            PaymentMethod::Pix => $payment->expires_at?->isPast() ?? true,
            PaymentMethod::Boleto => $payment->expires_at?->copy()->addWeekday()->isPast() ?? true,
            // A card "em análise" may take days; the daily reconciliation follows it.
            default => $payment->status !== PaymentStatus::InProcess,
        };
    }
}
