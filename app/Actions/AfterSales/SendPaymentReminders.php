<?php

namespace App\Actions\AfterSales;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Payment;
use Illuminate\Support\Facades\Mail;

/** Pix still open after 20 min; boleto due within 1 day (docs/05 §5.7). One reminder per charge. */
class SendPaymentReminders
{
    public function __invoke(): int
    {
        $sent = 0;

        Payment::query()
            ->whereNull('reminded_at')
            ->where('status', PaymentStatus::Pending)
            ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::PendingPayment))
            ->where(fn ($query) => $query
                ->where(fn ($pix) => $pix->where('method', PaymentMethod::Pix)->where('created_at', '<=', now()->subMinutes(20))->where('expires_at', '>', now()))
                ->orWhere(fn ($boleto) => $boleto->where('method', PaymentMethod::Boleto)->whereBetween('expires_at', [now(), now()->addDay()])))
            ->with('order.user')
            ->eachById(function (Payment $payment) use (&$sent) {
                Mail::to($payment->order->user)->queue(new OrderUpdateMail($payment->order, $payment->method === PaymentMethod::Pix ? 'pix_reminder' : 'boleto_reminder'));
                $payment->update(['reminded_at' => now()]);
                $sent++;
            });

        return $sent;
    }
}
