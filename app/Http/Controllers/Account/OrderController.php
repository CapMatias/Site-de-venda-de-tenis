<?php

namespace App\Http\Controllers\Account;

use App\Actions\AfterSales\RequestReturn;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Minha conta → Pedidos (docs/05 §5.3): timeline, tracking, 2ª via of Pix/boleto. */
class OrderController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $orders = $user->orders()->with('items')->latest('id')->paginate(10);

        return Inertia::render('Account/Orders', [
            'orders' => $orders->through(fn (Order $order) => [
                'number' => $order->number,
                'date' => $order->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y'),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'total' => Money::format($order->total_cents),
                'items' => $order->items->sum('quantity'),
                'image' => $order->items->first()?->image_path,
            ]),
        ]);
    }

    public function invoice(#[CurrentUser] User $user, Order $order): StreamedResponse
    {
        abort_unless($order->user_id === $user->id && $order->invoice_path && Storage::disk('local')->exists($order->invoice_path), 404);

        return Storage::disk('local')->download($order->invoice_path, 'nota-fiscal-'.basename($order->invoice_path));
    }

    public function show(#[CurrentUser] User $user, Order $order, Settings $settings): Response
    {
        abort_unless($order->user_id === $user->id, 404);
        $order->load(['items', 'payments' => fn ($query) => $query->latest('id'), 'trackingEvents' => fn ($query) => $query->latest('happened_at'), 'returnRequests']);
        $payment = $order->payments->first();
        $deliveredDays = $order->delivered_at ? (int) floor($order->delivered_at->diffInDays(now())) : null;

        return Inertia::render('Account/OrderShow', [
            'order' => [
                'number' => $order->number,
                'date' => $order->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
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
                'shipping' => ['label' => $order->shipping_service->label(), 'days' => $order->shipping_days, 'price' => $order->shipping_cents === 0 ? 'Grátis' : Money::format($order->shipping_cents)],
                'totals' => [
                    'subtotal' => Money::format($order->subtotal_cents),
                    'discount' => $order->discount_cents > 0 ? Money::format($order->discount_cents) : null,
                    'pix_discount' => $order->pix_discount_cents > 0 ? Money::format($order->pix_discount_cents) : null,
                    'total' => Money::format($order->total_cents),
                ],
                'invoice_url' => $order->invoice_path ? route('account.orders.invoice', $order) : $order->invoice_url,
                'tracking_code' => $order->tracking_code,
                'tracking_url' => $order->trackingUrl(),
            ],
            'payment' => $payment ? [
                'method' => $payment->method->label(),
                'status' => $payment->status->label(),
                'installments' => $payment->installments,
                'card_last4' => $payment->card_last4,
                'boleto_url' => $payment->status === PaymentStatus::Pending ? $payment->boleto_url : null,
            ] : null,
            // 2ª via / pay again: the checkout page shows the open Pix or boleto, or generates a new one.
            'payUrl' => $order->status === OrderStatus::PendingPayment ? route('checkout.order', $order) : null,
            'timeline' => $order->events()->where('visible_to_customer', true)->oldest('id')->get()
                ->map(fn (OrderEvent $event) => [
                    'date' => $event->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                    'status' => OrderStatus::tryFrom($event->status)?->label() ?? $event->status,
                    'note' => $event->note,
                ])->all(),
            'tracking' => $order->trackingEvents->map(fn (TrackingEvent $event) => [
                'date' => $event->happened_at->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'description' => $event->description,
                'location' => $event->location,
            ])->all(),
            'canReturn' => $order->status === OrderStatus::Delivered && $deliveredDays !== null
                && $deliveredDays <= RequestReturn::deadline($settings, 'defect')
                && array_sum(RequestReturn::returnable($order)) > 0,
            'canReview' => $order->status === OrderStatus::Delivered,
        ]);
    }
}
