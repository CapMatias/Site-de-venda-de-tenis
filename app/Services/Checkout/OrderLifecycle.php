<?php

namespace App\Services\Checkout;

use App\Enums\OrderStatus;
use App\Mail\AdminAlertMail;
use App\Mail\OrderUpdateMail;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockMovement;
use App\Models\Variant;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Order status transitions with their side effects (docs/05 §5.3). Invalid transitions are
 * ignored and logged. Callers hold a row lock on the order where races are possible (SyncPayment).
 */
class OrderLifecycle
{
    public function __construct(private Settings $settings) {}

    public function markPaid(Order $order, Payment $payment): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            $this->ignored($order, OrderStatus::Paid);
            $note = 'Pagamento aprovado depois do cancelamento: estornar pelo painel.';
            // Repeated webhooks for the same payment alert only once.
            if ($order->status === OrderStatus::Canceled && ! $order->events()->where('note', $note)->exists()) {
                $this->event($order, $note, visible: false);
                AdminAlertMail::notify("Pagamento recebido em pedido cancelado #{$order->number}", [
                    'O cliente pagou '.Money::format($payment->amount_cents)." ({$payment->method->label()}) depois que o pedido foi cancelado.",
                    'Estorne pelo painel em Pedidos ou fale com o cliente para refazer a compra.',
                ]);
            }

            return;
        }

        $order->applyPaymentMethod($payment->method);
        $lowStock = [];

        foreach ($order->items as $item) {
            if ($item->variant_id === null) {
                continue;
            }
            // Reservation becomes a sale: stock −q, reserved −q.
            DB::update(
                'UPDATE variants SET stock = GREATEST(CAST(stock AS SIGNED) - ?, 0), reserved = GREATEST(CAST(reserved AS SIGNED) - ?, 0) WHERE id = ?',
                [$item->quantity, $item->quantity, $item->variant_id],
            );
            StockMovement::query()->create(['variant_id' => $item->variant_id, 'delta' => -$item->quantity, 'reason' => 'sale', 'order_id' => $order->id]);

            $available = Variant::query()->find($item->variant_id)?->available() ?? 0;
            if ($available <= $this->settings->int('low_stock_threshold')) {
                $lowStock[] = "{$item->product_name} {$item->color_name} tam. {$item->size} ({$item->sku}): {$available} disponível(is)";
            }
        }

        if ($order->coupon_code && $coupon = Coupon::query()->where('code', $order->coupon_code)->first()) {
            $coupon->increment('used_count');
            $coupon->redemptions()->create(['user_id' => $order->user_id, 'order_id' => $order->id]);
        }

        $order->update(['status' => OrderStatus::Paid]);
        $this->event($order, 'Pagamento aprovado.');
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'paid'));

        AdminAlertMail::notify("Novo pedido pago #{$order->number}", [
            'Total: '.Money::format($order->total_cents)." ({$payment->method->label()})",
            "Envio: {$order->shipping_service->label()} para {$order->shipping_address['city']}/{$order->shipping_address['state']}",
        ]);
        if ($lowStock !== []) {
            AdminAlertMail::notify('Estoque baixo', $lowStock);
        }
    }

    /** A charge failed. Cards may be retried (up to 3); expired Pix/boleto end the order. */
    public function paymentFailed(Order $order, Payment $payment): void
    {
        $latest = $order->payments()->latest('id')->first();
        if ($order->status !== OrderStatus::PendingPayment || $latest?->isNot($payment)) {
            return; // the customer already started another attempt
        }
        if ($payment->method->isCard() && $order->cardAttempts() < OrderPayment::MAX_CARD_ATTEMPTS) {
            return;
        }

        $this->cancel($order, 'Pagamento não concluído.');
    }

    public function cancel(Order $order, string $note): void
    {
        $canceled = DB::transaction(function () use ($order, $note) {
            // Lock and re-read: a webhook may have paid the order since the caller loaded it.
            Order::query()->whereKey($order->id)->lockForUpdate()->value('id');
            $order->refresh();
            if ($order->status !== OrderStatus::PendingPayment) {
                $this->ignored($order, OrderStatus::Canceled); // paid orders are canceled with a refund in the admin (Phase 6)

                return false;
            }

            foreach ($order->items as $item) {
                if ($item->variant_id !== null) {
                    DB::update('UPDATE variants SET reserved = GREATEST(CAST(reserved AS SIGNED) - ?, 0) WHERE id = ?', [$item->quantity, $item->variant_id]);
                }
            }

            $order->update(['status' => OrderStatus::Canceled]);
            $this->event($order, $note);

            return true;
        });
        if ($canceled) {
            Mail::to($order->user)->queue(new OrderUpdateMail($order, 'canceled'));
        }
    }

    /** Label generated (admin, Phase 6): tracking code and link go to the customer. */
    public function markShipped(Order $order, string $trackingCode, ?string $labelId = null, ?string $labelUrl = null): void
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true)) {
            $this->ignored($order, OrderStatus::Shipped);

            return;
        }

        $order->update([
            'status' => OrderStatus::Shipped,
            'tracking_code' => $trackingCode,
            'shipping_label_id' => $labelId ?? $order->shipping_label_id,
            'label_url' => $labelUrl ?? $order->label_url,
        ]);
        $this->event($order, "Pedido enviado. Código de rastreio: {$trackingCode}.");
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'shipped'));
    }

    /** Detected by the tracking job (or set in the admin). */
    public function markDelivered(Order $order, Carbon $deliveredAt): void
    {
        if ($order->status !== OrderStatus::Shipped) {
            $this->ignored($order, OrderStatus::Delivered);

            return;
        }

        $order->update(['status' => OrderStatus::Delivered, 'delivered_at' => $deliveredAt]);
        $this->event($order, 'Pedido entregue.');
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'delivered'));
    }

    public function markRefunded(Order $order): void
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::PartiallyRefunded], true)) {
            $this->ignored($order, OrderStatus::Refunded);

            return;
        }

        $order->update(['status' => OrderStatus::Refunded]);
        $this->event($order, 'Pagamento estornado.');
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'refunded'));
    }

    /** Admin: picking started (or outbound label generated). */
    public function markPreparing(Order $order): void
    {
        if ($order->status !== OrderStatus::Paid) {
            $this->ignored($order, OrderStatus::Preparing);

            return;
        }
        $order->update(['status' => OrderStatus::Preparing]);
        $this->event($order, 'Pedido em separação.');
    }

    /** Admin: paid order canceled after a full refund. Sold pairs go back to stock. */
    public function cancelPaid(Order $order, string $note): void
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true)) {
            $this->ignored($order, OrderStatus::Canceled);

            return;
        }
        foreach ($order->items as $item) {
            if ($item->variant_id !== null) {
                DB::update('UPDATE variants SET stock = stock + ? WHERE id = ?', [$item->quantity, $item->variant_id]);
                StockMovement::query()->create(['variant_id' => $item->variant_id, 'delta' => $item->quantity, 'reason' => 'cancelamento', 'order_id' => $order->id]);
            }
        }
        $order->update(['status' => OrderStatus::Canceled]);
        $this->event($order, $note);
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'canceled'));
    }

    public function markPartiallyRefunded(Order $order, string $amount): void
    {
        $order->update(['status' => OrderStatus::PartiallyRefunded]);
        $this->event($order, "Estorno parcial de {$amount}.");
        Mail::to($order->user)->queue(new OrderUpdateMail($order, 'refunded'));
    }

    /** Internal note (never shown to the customer). */
    public function note(Order $order, string $note, ?int $userId): void
    {
        $order->events()->create(['status' => $order->status->value, 'note' => $note, 'visible_to_customer' => false, 'user_id' => $userId]);
    }

    public function flagChargeback(Order $order): void
    {
        $this->event($order, 'Contestação (chargeback) aberta no Mercado Pago.', visible: false);
        AdminAlertMail::notify("Chargeback no pedido #{$order->number}", [
            'O comprador abriu uma contestação no Mercado Pago.',
            'Confira no painel do Mercado Pago e reúna os comprovantes de entrega.',
        ]);
    }

    private function event(Order $order, string $note, bool $visible = true): void
    {
        $order->events()->create(['status' => $order->status->value, 'note' => $note, 'visible_to_customer' => $visible]);
    }

    private function ignored(Order $order, OrderStatus $to): void
    {
        Log::info('Ignored order transition.', ['order' => $order->number, 'from' => $order->status->value, 'to' => $to->value]);
    }
}
