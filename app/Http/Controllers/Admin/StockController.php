<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use App\Models\Variant;
use App\Services\Audit;
use App\Services\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Estoque por SKU (docs/06): ajuste com motivo, histórico e relatórios rápidos. */
class StockController extends Controller
{
    public const REASONS = ['entrada' => 'Entrada de mercadoria', 'inventario' => 'Inventário', 'avaria' => 'Avaria/perda', 'ajuste' => 'Ajuste'];

    public function index(Request $request, Settings $settings): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'view' => ['nullable', 'in:baixo,parados,avise-me'],
            'baixo' => ['nullable'],
        ]);
        $view = $filters['view'] ?? ($request->has('baixo') ? 'baixo' : null);

        $variants = Variant::query()
            ->with('color:id,product_id,name', 'color.product:id,name')
            ->withCount(['alerts as pending_alerts' => fn ($q) => $q->whereNull('notified_at')])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('sku', 'like', "{$term}%")
                ->orWhereHas('color.product', fn ($p) => $p->where('name', 'like', "%{$term}%"))))
            ->when($view === 'baixo', fn ($q) => $q->whereRaw('CAST(stock AS SIGNED) - CAST(reserved AS SIGNED) <= ?', [$settings->int('low_stock_threshold')]))
            ->when($view === 'parados', fn ($q) => $q->where('stock', '>', 0)
                ->whereDoesntHave('movements', fn ($m) => $m->where('reason', 'sale')->where('created_at', '>=', now()->subDays(60))))
            ->when($view === 'avise-me', fn ($q) => $q->having('pending_alerts', '>', 0)->orderByDesc('pending_alerts'))
            ->orderBy('product_color_id')->orderBy('size')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (Variant $v) => [
                'id' => $v->id,
                'sku' => $v->sku,
                'product' => $v->color->product->name,
                'product_id' => $v->color->product_id,
                'color' => $v->color->name,
                'size' => $v->size,
                'stock' => $v->stock,
                'reserved' => $v->reserved,
                'available' => $v->available(),
                'alerts' => (int) $v->getAttribute('pending_alerts'),
            ]);

        return Inertia::render('Admin/Stock', [
            'variants' => $variants,
            'filters' => ['q' => $filters['q'] ?? null, 'view' => $view],
            'reasons' => self::REASONS,
            'threshold' => $settings->int('low_stock_threshold'),
        ]);
    }

    public function adjust(Request $request, Variant $variant): RedirectResponse
    {
        $data = $request->validate([
            'delta' => ['required', 'integer', 'not_in:0', 'between:-99999,99999'],
            'reason' => ['required', 'in:'.implode(',', array_keys(self::REASONS))],
            'note' => ['nullable', 'string', 'max:120'],
        ]);
        self::move($variant, (int) $data['delta'], $data['reason'], $request->user()?->id, $data['note'] ?? null);

        return back()->with('success', "Estoque de {$variant->sku} ajustado.");
    }

    public function history(Variant $variant): JsonResponse
    {
        return response()->json($variant->movements()->with('user:id,name')->latest('id')->limit(50)->get()
            ->map(fn (StockMovement $m) => [
                'date' => $m->created_at?->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i'),
                'delta' => $m->delta,
                'reason' => $m->reason,
                'order_id' => $m->order_id,
                'user' => $m->user?->name,
            ]));
    }

    /** Atomic stock change + movement + audit. Never below zero. */
    public static function move(Variant $variant, int $delta, string $reason, ?int $userId, ?string $note = null): void
    {
        DB::transaction(function () use ($variant, $delta, $reason, $userId, $note) {
            $before = (int) Variant::query()->whereKey($variant->id)->lockForUpdate()->value('stock');
            $after = max(0, $before + $delta);
            Variant::query()->whereKey($variant->id)->update(['stock' => $after]);
            StockMovement::query()->create(['variant_id' => $variant->id, 'delta' => $after - $before, 'reason' => mb_substr($note ? "{$reason}: {$note}" : $reason, 0, 40), 'user_id' => $userId]);
            Audit::log('stock.adjusted', $variant, ['stock' => $before], ['stock' => $after, 'reason' => $reason]);
            $variant->stock = $after;
        });
    }
}
