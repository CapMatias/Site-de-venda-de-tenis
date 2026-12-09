<?php

namespace App\Actions\Admin;

use App\Contracts\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\Audit;
use App\Services\Checkout\OrderLifecycle;
use App\Services\Money;
use Illuminate\Validation\ValidationException;

/** Estorno total/parcial pelo painel (docs/04, docs/06). The webhook that follows is idempotent. */
class RefundPayment
{
    public function __construct(private PaymentProvider $payments, private OrderLifecycle $lifecycle) {}

    /** @param  int|null  $amountCents  null = everything still refundable */
    public function __invoke(Order $order, ?int $amountCents, string $reason, ?User $by, bool $cancel = false): Refund
    {
        $payment = $order->payments()->where('status', PaymentStatus::Approved)->latest('id')->first()
            ?? throw ValidationException::withMessages(['amount' => 'Não há pagamento aprovado para estornar.']);

        $refunded = (int) $payment->refunds()->sum('amount_cents');
        $remaining = $payment->amount_cents - $refunded;
        $amount = $amountCents ?? $remaining;
        if ($amount < 1 || $amount > $remaining) {
            throw ValidationException::withMessages(['amount' => 'O valor máximo para estorno é '.Money::format($remaining).'.']);
        }

        $providerId = $this->payments->refund(
            (string) $payment->provider_id,
            $amount === $payment->amount_cents ? null : $amount,
            "refund-{$payment->id}-{$refunded}-{$amount}",
        );
        $refund = $payment->refunds()->create(['amount_cents' => $amount, 'provider_refund_id' => $providerId, 'reason' => mb_substr($reason, 0, 255), 'user_id' => $by?->id]);

        if ($amount === $remaining) {
            $payment->update(['status' => PaymentStatus::Refunded]);
            $cancel ? $this->lifecycle->cancelPaid($order, "Pedido cancelado com estorno. {$reason}") : $this->lifecycle->markRefunded($order);
        } else {
            $this->lifecycle->markPartiallyRefunded($order, Money::format($amount));
        }
        Audit::log('order.refunded', $order, [], ['amount_cents' => $amount, 'reason' => $reason, 'refund_id' => $providerId]);

        return $refund;
    }
}
