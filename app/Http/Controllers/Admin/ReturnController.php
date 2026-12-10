<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\CreateExchangeOrder;
use App\Actions\Admin\RefundPayment;
use App\Actions\AfterSales\IssueReverseLabel;
use App\Actions\AfterSales\RequestReturn;
use App\Enums\ReturnStatus;
use App\Exceptions\PaymentFailed;
use App\Http\Controllers\Controller;
use App\Mail\ReturnUpdateMail;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Audit;
use App\Services\Money;
use Closure;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/** Fila de trocas e devoluções (docs/06): approve/reject, labels, receive, refund or exchange order. */
class ReturnController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status', 'open');
        $returns = ReturnRequest::query()
            ->with(['order:id,number,user_id', 'order.user:id,name,email', 'items.orderItem', 'items.desiredVariant.color'])
            ->when($status === 'open', fn ($q) => $q->whereNotIn('status', [ReturnStatus::Completed, ReturnStatus::Rejected, ReturnStatus::Canceled]))
            ->when($status !== 'open' && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (ReturnRequest $r) => [
                'id' => $r->id,
                'order' => ['id' => $r->order_id, 'number' => $r->order->number, 'customer' => $r->order->user->name],
                'type' => $r->type->label(),
                'is_exchange' => $r->items->contains(fn (ReturnItem $i) => $i->desired_variant_id !== null),
                'motive' => RequestReturn::MOTIVES[$r->motive] ?? $r->motive,
                'reason' => $r->reason,
                'status' => $r->status->value,
                'status_label' => $r->status->label(),
                'date' => $r->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y'),
                'value' => Money::format($r->items->sum(fn (ReturnItem $i) => $i->orderItem->unit_cents * $i->quantity)),
                'items' => $r->items->map(fn (ReturnItem $i) => "{$i->quantity}× {$i->orderItem->product_name} {$i->orderItem->color_name} {$i->orderItem->size}"
                    .($i->desiredVariant ? " → {$i->desiredVariant->color->name} {$i->desiredVariant->size}" : '')),
                'label_url' => $r->reverse_label_url,
                'reverse_code' => $r->reverse_code,
            ]);

        return Inertia::render('Admin/Returns', [
            'returns' => $returns,
            'status' => $status,
            'statuses' => array_map(fn (ReturnStatus $s) => ['value' => $s->value, 'label' => $s->label()], ReturnStatus::cases()),
        ]);
    }

    public function approve(ReturnRequest $return, IssueReverseLabel $issue): RedirectResponse
    {
        abort_unless($return->status === ReturnStatus::Requested, 422, 'Esta solicitação já foi analisada.');
        $issue($return);
        Audit::log('return.approved', $return);

        return back()->with('success', $return->fresh()?->status === ReturnStatus::LabelIssued ? 'Aprovada. Etiqueta enviada ao cliente.' : 'Aprovada. Emita a etiqueta reversa no painel da transportadora e reenvie.');
    }

    public function reissue(ReturnRequest $return, IssueReverseLabel $issue): RedirectResponse
    {
        abort_unless(in_array($return->status, [ReturnStatus::Approved, ReturnStatus::LabelIssued], true), 422);
        $issue($return);
        Audit::log('return.label_reissued', $return);

        return back()->with('success', 'Etiqueta reenviada.');
    }

    public function reject(Request $request, ReturnRequest $return): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        abort_unless(in_array($return->status, [ReturnStatus::Requested, ReturnStatus::Approved, ReturnStatus::LabelIssued], true), 422);

        $this->releaseReservations($return);
        $return->update(['status' => ReturnStatus::Rejected, 'reason' => trim("{$return->reason}\n\nRecusa: {$data['reason']}")]);
        Mail::to($return->order->user)->queue(new ReturnUpdateMail($return, 'rejected'));
        Audit::log('return.rejected', $return, [], ['reason' => $data['reason']]);

        return back()->with('success', 'Solicitação recusada. O cliente foi avisado.');
    }

    public function receive(Request $request, ReturnRequest $return): RedirectResponse
    {
        return $this->oneAtATime($return, fn () => $this->receiveLocked($request, $return->refresh()));
    }

    private function receiveLocked(Request $request, ReturnRequest $return): RedirectResponse
    {
        abort_unless(in_array($return->status, [ReturnStatus::Approved, ReturnStatus::LabelIssued, ReturnStatus::InTransit], true), 422, 'Aprove a solicitação antes de receber.');

        DB::transaction(function () use ($return, $request) {
            foreach ($return->items()->with('orderItem')->get() as $item) {
                if ($item->orderItem->variant_id !== null) {
                    DB::update('UPDATE variants SET stock = stock + ? WHERE id = ?', [$item->quantity, $item->orderItem->variant_id]);
                    StockMovement::query()->create(['variant_id' => $item->orderItem->variant_id, 'delta' => $item->quantity, 'reason' => 'devolucao', 'order_id' => $return->order_id, 'user_id' => $request->user()?->id]);
                }
            }
            $return->update(['status' => ReturnStatus::Received]);
        });
        Audit::log('return.received', $return);

        return back()->with('success', 'Recebimento registrado. Os pares voltaram ao estoque.');
    }

    public function resolve(Request $request, #[CurrentUser] User $user, ReturnRequest $return, RefundPayment $refund, CreateExchangeOrder $exchange): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', 'in:refund,exchange']]);

        return $this->oneAtATime($return, fn () => $this->resolveLocked($data, $user, $return->refresh(), $refund, $exchange));
    }

    /** A double click must not restock or refund twice: one request per return, status re-read inside. */
    private function oneAtATime(ReturnRequest $return, Closure $work): RedirectResponse
    {
        return Cache::lock("return:{$return->id}", 60)->get($work)
            ?: back()->with('error', 'Esta solicitação já está sendo processada. Atualize a página.');
    }

    /** @param  array{action: string}  $data */
    private function resolveLocked(array $data, User $user, ReturnRequest $return, RefundPayment $refund, CreateExchangeOrder $exchange): RedirectResponse
    {
        abort_unless($return->status === ReturnStatus::Received, 422, 'Confirme o recebimento antes de concluir.');
        $return->load('order', 'items.orderItem');

        if ($data['action'] === 'refund') {
            abort_unless($user->can('orders.refund'), 403, 'Estornar exige a permissão de estorno.');
            // Refund what was actually paid for these pairs: coupon and Pix discounts are shared pro rata.
            $order = $return->order;
            $items = (int) $return->items->sum(fn (ReturnItem $i) => $i->orderItem->unit_cents * $i->quantity);
            $paidGoods = $order->subtotal_cents - $order->discount_cents - $order->pix_discount_cents;
            $amount = $order->subtotal_cents > 0 ? intdiv($items * $paidGoods, $order->subtotal_cents) : 0;
            try {
                $result = $refund($return->order, $amount, "Devolução #{$return->id}", $user);
            } catch (PaymentFailed $e) {
                report($e);

                return back()->with('error', 'O Mercado Pago recusou o estorno. Tente de novo em alguns minutos.');
            }
            $this->releaseReservations($return);
            $return->update(['status' => ReturnStatus::Completed, 'refund_id' => $result->id]);
        } else {
            $order = $exchange($return);
            $return->update(['status' => ReturnStatus::Completed, 'new_order_id' => $order->id]);
        }
        Mail::to($return->order->user)->queue(new ReturnUpdateMail($return, 'completed'));
        Audit::log('return.completed', $return, [], ['action' => $data['action']]);

        return back()->with('success', $data['action'] === 'refund' ? 'Estorno feito e solicitação concluída.' : 'Pedido de troca criado (aguardando separação).');
    }

    /** Exchange sizes reserved at request time go back on sale. */
    private function releaseReservations(ReturnRequest $return): void
    {
        foreach ($return->items()->whereNotNull('desired_variant_id')->get() as $item) {
            DB::update('UPDATE variants SET reserved = GREATEST(CAST(reserved AS SIGNED) - ?, 0) WHERE id = ?', [$item->quantity, $item->desired_variant_id]);
        }
    }
}
