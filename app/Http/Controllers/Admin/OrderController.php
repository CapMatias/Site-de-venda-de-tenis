<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\RefundPayment;
use App\Contracts\PaymentProvider;
use App\Contracts\ShippingProvider;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentFailed;
use App\Exceptions\ShippingUnavailable;
use App\Http\Controllers\Controller;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\Audit;
use App\Services\Checkout\OrderLifecycle;
use App\Services\Money;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pedidos (docs/06): filters, detail and actions. Each action route carries its own permission. */
class OrderController extends Controller
{
    public function __construct(private OrderLifecycle $lifecycle) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'method' => ['nullable', 'string', 'max:20'],
            'uf' => ['nullable', 'string', 'size:2'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = Order::query()
            ->with(['user:id,name,email', 'payments' => fn ($q) => $q->latest('id')])
            ->when($filters['q'] ?? null, function ($q, $term) {
                $digits = preg_replace('/\D/', '', $term);
                $q->where(fn ($w) => $w->where('number', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%")
                        ->when(strlen((string) $digits) === 11, fn ($c) => $c->orWhere('cpf', $digits))));
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['method'] ?? null, fn ($q, $method) => $q->whereHas('payments', fn ($p) => $p->where('method', $method)))
            ->when($filters['uf'] ?? null, fn ($q, $uf) => $q->where('shipping_address->state', strtoupper($uf)))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', now()->parse($from, 'America/Sao_Paulo')->startOfDay()->utc()))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<', now()->parse($to, 'America/Sao_Paulo')->startOfDay()->addDay()->utc()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Order $order) => [
                'id' => $order->id,
                'number' => $order->number,
                'date' => $order->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'customer' => $order->user->name,
                'email' => $order->user->email,
                'total' => Money::format($order->total_cents),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'method' => $order->payments->first()?->method->label(),
                'uf' => $order->shipping_address['state'] ?? null,
                'has_label' => $order->shipping_label_id !== null,
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => array_map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()], OrderStatus::cases()),
            'methods' => array_map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()], PaymentMethod::cases()),
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['user', 'items', 'payments.refunds', 'events.user:id,name', 'trackingEvents' => fn ($q) => $q->latest('happened_at'), 'returnRequests']);
        $phone = preg_replace('/\D/', '', (string) $order->user->phone);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'number' => $order->number,
                'date' => $order->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'customer' => ['id' => $order->user->id, 'name' => $order->user->name, 'email' => $order->user->email, 'cpf' => $order->user->cpf, 'phone' => $order->user->phone,
                    'whatsapp' => $phone !== '' ? "https://wa.me/55{$phone}?text=".rawurlencode("Olá! Sobre o seu pedido #{$order->number}:") : null],
                'address' => $order->shipping_address,
                'shipping' => ['label' => $order->shipping_service->label(), 'price' => Money::format($order->shipping_cents), 'days' => $order->shipping_days, 'fallback' => $order->shipping_fallback],
                'totals' => ['subtotal' => Money::format($order->subtotal_cents), 'discount' => Money::format($order->discount_cents), 'pix_discount' => Money::format($order->pix_discount_cents), 'total' => Money::format($order->total_cents), 'coupon' => $order->coupon_code],
                'items' => $order->items->map(fn (OrderItem $i) => ['id' => $i->id, 'name' => $i->product_name, 'color' => $i->color_name, 'size' => $i->size, 'sku' => $i->sku, 'quantity' => $i->quantity, 'unit' => Money::format($i->unit_cents), 'image' => $i->image_path]),
                'tracking_code' => $order->tracking_code,
                'tracking_url' => $order->trackingUrl(),
                'label_url' => $order->label_url,
                'has_label' => $order->shipping_label_id !== null,
                'invoice' => [...$order->only(['invoice_number', 'invoice_key', 'invoice_url']), 'file' => $order->invoice_path ? route('admin.orders.invoice.file', $order) : null],
            ],
            'payments' => $order->payments->map(fn (Payment $p) => [
                'id' => $p->id,
                'provider_id' => $p->provider_id,
                'method' => $p->method->label(),
                'status' => $p->status->label(),
                'approved' => $p->status === PaymentStatus::Approved,
                'amount' => Money::format($p->amount_cents),
                'installments' => $p->installments,
                'card' => $p->card_last4 ? "{$p->card_brand} final {$p->card_last4}" : null,
                'refundable' => $p->status === PaymentStatus::Approved ? number_format(($p->amount_cents - (int) $p->refunds->sum('amount_cents')) / 100, 2, '.', '') : null,
                'refunds' => $p->refunds->map(fn (Refund $r) => ['amount' => Money::format($r->amount_cents), 'reason' => $r->reason, 'date' => $r->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i')]),
            ]),
            'events' => $order->events->sortByDesc('id')->values()->map(fn (OrderEvent $e) => [
                'date' => $e->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'status' => OrderStatus::tryFrom($e->status)?->label() ?? $e->status,
                'note' => $e->note,
                'internal' => ! $e->visible_to_customer,
                'user' => $e->user?->name,
            ]),
            'tracking' => $order->trackingEvents->map(fn (TrackingEvent $t) => ['date' => $t->happened_at->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'), 'description' => $t->description, 'location' => $t->location]),
        ]);
    }

    public function prepare(Order $order): RedirectResponse
    {
        $this->lifecycle->markPreparing($order);
        Audit::log('order.preparing', $order);

        return back()->with('success', 'Pedido em separação.');
    }

    public function label(Order $order, ShippingProvider $shipping): RedirectResponse
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true) || $order->shipping_label_id !== null) {
            return back()->with('error', 'A etiqueta só pode ser gerada uma vez, para pedidos pagos.');
        }
        try {
            $label = $shipping->createLabel($order);
        } catch (ShippingUnavailable $e) {
            report($e);

            return back()->with('error', 'Não foi possível gerar a etiqueta: '.$e->getMessage());
        }
        $order->update(['shipping_label_id' => $label->labelId, 'label_url' => $label->labelUrl]);
        $this->lifecycle->markPreparing($order);
        Audit::log('order.label', $order, [], ['label_id' => $label->labelId]);

        return back()->with('success', 'Etiqueta gerada. O pedido muda para "enviado" quando a transportadora registrar a postagem.');
    }

    public function printLabels(Request $request, ShippingProvider $shipping): HttpResponse
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:100'], 'ids.*' => ['integer']]);
        $labels = Order::query()->whereIn('id', $data['ids'])->whereNotNull('shipping_label_id')->pluck('shipping_label_id')->map(fn ($id) => (string) $id)->values()->all();
        if ($labels === []) {
            return back()->with('error', 'Nenhum dos pedidos selecionados tem etiqueta gerada.');
        }
        try {
            return Inertia::location($shipping->printLabels($labels));
        } catch (ShippingUnavailable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function pickList(Request $request): Response
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))));

        $orders = Order::query()->with('items', 'user:id,name')
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->whereIn('status', [OrderStatus::Paid, OrderStatus::Preparing]))
            ->oldest('id')->limit(100)->get();

        return Inertia::render('Admin/Orders/PickList', [
            'orders' => $orders->map(fn (Order $o) => [
                'number' => $o->number,
                'customer' => $o->user->name,
                'service' => $o->shipping_service->label(),
                'items' => $o->items->map(fn (OrderItem $i) => ['sku' => $i->sku, 'name' => $i->product_name, 'color' => $i->color_name, 'size' => $i->size, 'quantity' => $i->quantity]),
            ]),
        ]);
    }

    public function tracking(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['tracking_code' => ['required', 'string', 'max:40']]);
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true)) {
            $order->update(['tracking_code' => strtoupper($data['tracking_code'])]); // correcting a code already sent

            return back()->with('success', 'Código de rastreio atualizado.');
        }
        $this->lifecycle->markShipped($order, strtoupper($data['tracking_code']));
        Audit::log('order.shipped', $order, [], ['tracking_code' => $data['tracking_code']]);

        return back()->with('success', 'Pedido marcado como enviado. O cliente recebeu o rastreio por e-mail.');
    }

    public function delivered(Order $order): RedirectResponse
    {
        $this->lifecycle->markDelivered($order, now());
        Audit::log('order.delivered', $order);

        return back()->with('success', 'Pedido marcado como entregue.');
    }

    public function invoice(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'invoice_number' => ['required', 'string', 'max:20'],
            'invoice_key' => ['nullable', 'digits:44'],
            'invoice_url' => ['nullable', 'url:https', 'max:255'],
            'invoice_file' => ['nullable', 'file', 'mimes:pdf,xml', 'max:2048'],
        ], ['invoice_key.digits' => 'A chave de acesso tem 44 dígitos.', 'invoice_file.mimes' => 'Envie o XML ou o PDF (DANFE) da nota.']);
        $order->fill([...Arr::except($data, 'invoice_file'), 'invoice_status' => 'issued']);
        if ($file = $request->file('invoice_file')) {
            if ($order->invoice_path) {
                Storage::disk('local')->delete($order->invoice_path);
            }
            $order->invoice_path = $file->storeAs('invoices', "{$order->number}.{$file->guessExtension()}", 'local');
        }
        Audit::save('order.invoice', $order);
        $this->lifecycle->note($order, "Nota fiscal {$data['invoice_number']} anexada.", $request->user()?->id);

        return back()->with('success', 'Nota fiscal salva.');
    }

    public function invoiceFile(Order $order): StreamedResponse
    {
        abort_unless($order->invoice_path && Storage::disk('local')->exists($order->invoice_path), 404);

        return Storage::disk('local')->download($order->invoice_path, 'nota-fiscal-'.basename($order->invoice_path));
    }

    public function cancel(Request $request, #[CurrentUser] User $user, Order $order, PaymentProvider $payments, RefundPayment $refund): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        if ($order->status === OrderStatus::PendingPayment) {
            foreach ($order->payments()->where('status', PaymentStatus::Pending)->get() as $payment) {
                try {
                    $payments->cancel((string) $payment->provider_id); // Pix/boleto stop being payable
                } catch (PaymentFailed $e) {
                    report($e);
                }
            }
            $this->lifecycle->cancel($order, "Pedido cancelado pela loja. {$data['reason']}");
            Audit::log('order.canceled', $order, [], ['reason' => $data['reason']]);

            return back()->with('success', 'Pedido cancelado.');
        }

        if (in_array($order->status, [OrderStatus::Paid, OrderStatus::Preparing], true)) {
            abort_unless($user->can('orders.refund'), 403, 'Pedido pago: o cancelamento exige estorno. Peça a um gerente.');
            try {
                $refund($order, null, $data['reason'], $user, cancel: true);
            } catch (PaymentFailed $e) {
                report($e);

                return back()->with('error', 'O Mercado Pago recusou o estorno. Tente de novo em alguns minutos.');
            }

            return back()->with('success', 'Pedido cancelado e pagamento estornado. O estoque foi devolvido.');
        }

        return back()->with('error', 'Pedido já enviado: use troca/devolução ou estorno.');
    }

    public function refund(Request $request, #[CurrentUser] User $user, Order $order, RefundPayment $refund): RedirectResponse
    {
        $data = $request->validate(['amount' => ['nullable', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'max:255']]);
        try {
            $refund($order, isset($data['amount']) ? (int) round((float) $data['amount'] * 100) : null, $data['reason'], $user);
        } catch (PaymentFailed $e) {
            report($e);

            return back()->with('error', 'O Mercado Pago recusou o estorno. Tente de novo em alguns minutos.');
        }

        return back()->with('success', 'Estorno solicitado ao Mercado Pago.');
    }

    public function resend(Order $order): RedirectResponse
    {
        $kind = match ($order->status) {
            OrderStatus::PendingPayment => 'received',
            OrderStatus::Shipped => 'shipped',
            OrderStatus::Delivered => 'delivered',
            OrderStatus::Canceled => 'canceled',
            OrderStatus::Refunded, OrderStatus::PartiallyRefunded => 'refunded',
            default => 'paid',
        };
        Mail::to($order->user)->queue(new OrderUpdateMail($order, $kind));
        Audit::log('order.email_resent', $order, [], ['kind' => $kind]);

        return back()->with('success', 'E-mail reenviado.');
    }

    public function note(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $this->lifecycle->note($order, $data['note'], $request->user()?->id);

        return back()->with('success', 'Nota interna salva.');
    }
}
