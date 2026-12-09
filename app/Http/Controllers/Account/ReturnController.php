<?php

namespace App\Http\Controllers\Account;

use App\Actions\AfterSales\RequestReturn;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\StoreReturnRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\User;
use App\Models\Variant;
use App\Services\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Minha conta → Trocas e devoluções (docs/05 §5.5). */
class ReturnController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $returns = ReturnRequest::query()
            ->whereHas('order', fn ($order) => $order->where('user_id', $user->id))
            ->with(['order:id,number', 'items.orderItem'])
            ->latest('id')
            ->get();

        return Inertia::render('Account/Returns', [
            'returns' => $returns->map(fn (ReturnRequest $return) => [
                'id' => $return->id,
                'order' => $return->order->number,
                'type' => $return->type->label(),
                'motive' => RequestReturn::MOTIVES[$return->motive] ?? $return->motive,
                'status' => $return->status->value,
                'status_label' => $return->status->label(),
                'date' => $return->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y'),
                'items' => $return->items->map(fn ($item) => "{$item->quantity}× {$item->orderItem->product_name} ({$item->orderItem->color_name}, {$item->orderItem->size})")->all(),
                'reverse_code' => $return->reverse_code,
                'label_url' => $return->reverse_label_url,
            ])->all(),
        ]);
    }

    public function create(#[CurrentUser] User $user, Order $order, Settings $settings): Response
    {
        abort_unless($order->user_id === $user->id && $order->status === OrderStatus::Delivered, 404);
        $order->load('items.variant.color.product.colors.variants');
        $returnable = RequestReturn::returnable($order);
        $days = $order->delivered_at ? (int) floor($order->delivered_at->diffInDays(now())) : 0;

        return Inertia::render('Account/ReturnCreate', [
            'order' => ['number' => $order->number, 'delivered' => $order->delivered_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y')],
            'items' => $order->items->filter(fn (OrderItem $item) => ($returnable[$item->id] ?? 0) > 0)->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'name' => $item->product_name,
                'color' => $item->color_name,
                'size' => $item->size,
                'image' => $item->image_path,
                'max' => $returnable[$item->id],
                // Exchange options: every in-stock size/colour of the same model.
                'options' => $item->variant?->color->product->colors->flatMap(fn ($color) => $color->variants
                    ->filter(fn (Variant $v) => $v->available() > 0 && $v->id !== $item->variant_id)
                    ->sortBy(fn (Variant $v) => (float) $v->size)
                    ->map(fn (Variant $v) => ['id' => $v->id, 'label' => "{$color->name} · Tam. {$v->size}"]))->values()->all() ?? [],
            ])->values()->all(),
            'motives' => collect(RequestReturn::MOTIVES)->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'days' => RequestReturn::deadline($settings, $value),
                'open' => $days <= RequestReturn::deadline($settings, $value),
            ])->values()->all(),
            'regretDays' => $settings->int('regret_days'),
        ]);
    }

    public function store(StoreReturnRequest $request, #[CurrentUser] User $user, Order $order, RequestReturn $requestReturn): RedirectResponse
    {
        abort_unless($order->user_id === $user->id, 404);
        $order->load('items.variant.color');

        $return = $requestReturn($order, $request->string('motive')->toString(), $request->string('reason')->trim()->toString(), $request->lines());

        return redirect()->route('returns.index')->with('success', $return->reverse_label_url
            ? 'Solicitação aprovada! A etiqueta de postagem está disponível abaixo e no seu e-mail.'
            : 'Solicitação enviada! Avisaremos por e-mail a cada etapa.');
    }
}
