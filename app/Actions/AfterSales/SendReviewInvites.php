<?php

namespace App\Actions\AfterSales;

use App\Enums\OrderStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;

/** "Convite para avaliar" 7 days after delivery (docs/03 §3.9). */
class SendReviewInvites
{
    public function __invoke(): int
    {
        $sent = 0;

        Order::query()
            ->where('status', OrderStatus::Delivered)
            ->whereNull('review_invited_at')
            ->where('delivered_at', '<=', now()->subDays(7))
            ->with('user')
            ->eachById(function (Order $order) use (&$sent) {
                Mail::to($order->user)->queue(new OrderUpdateMail($order, 'review_invite'));
                $order->update(['review_invited_at' => now()]);
                $sent++;
            });

        return $sent;
    }
}
