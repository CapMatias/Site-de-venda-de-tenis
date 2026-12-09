<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReturnStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ReturnRequest;
use App\Models\Review;
use App\Models\User;
use App\Models\Variant;
use App\Services\Money;
use App\Services\Settings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Statuses that count as revenue. */
    public const SOLD = ['paid', 'preparing', 'shipped', 'delivered', 'partially_refunded'];

    public function __invoke(Request $request, #[CurrentUser] User $user, Settings $settings): Response
    {
        $period = in_array($request->query('period'), ['today', '7', '30', 'custom'], true) ? (string) $request->query('period') : '7';
        [$from, $to] = self::range($period, $request->query('from'), $request->query('to'));

        return Inertia::render('Admin/Dashboard', [
            'period' => $period,
            'from' => $from->copy()->setTimezone('America/Sao_Paulo')->toDateString(),
            'to' => $to->copy()->subSecond()->setTimezone('America/Sao_Paulo')->toDateString(),
            'sales' => $user->can('dashboard.view') ? self::sales($from, $to) : null,
            'alerts' => self::alerts($settings),
        ]);
    }

    /** @return array{0: Carbon, 1: Carbon} UTC range, end exclusive */
    public static function range(string $period, mixed $from = null, mixed $to = null): array
    {
        $tz = 'America/Sao_Paulo';
        $end = now($tz)->startOfDay()->addDay();
        $start = match ($period) {
            'today' => now($tz)->startOfDay(),
            '30' => now($tz)->startOfDay()->subDays(29),
            'custom' => Carbon::parse(is_string($from) ? $from : 'today', $tz)->startOfDay(),
            default => now($tz)->startOfDay()->subDays(6),
        };
        if ($period === 'custom' && is_string($to)) {
            $end = Carbon::parse($to, $tz)->startOfDay()->addDay();
        }

        return [$start->utc(), $end->utc()];
    }

    /** @return array<string, mixed> */
    private static function sales(Carbon $from, Carbon $to): array
    {
        $orders = Order::query()->whereIn('status', self::SOLD)->where('created_at', '>=', $from)->where('created_at', '<', $to);
        $count = (clone $orders)->count();
        $revenue = (int) (clone $orders)->sum('total_cents');
        $ids = (clone $orders)->select('id');

        $byMethod = Payment::query()->whereIn('order_id', $ids)->where('status', PaymentStatus::Approved)
            ->selectRaw('method, COUNT(*) AS total')->groupBy('method')->pluck('total', 'method');
        $methodTotal = max(1, (int) $byMethod->sum());

        $daily = (clone $orders)
            ->selectRaw("DATE(CONVERT_TZ(created_at, '+00:00', '-03:00')) AS day, SUM(total_cents) AS cents, COUNT(*) AS orders")
            ->groupBy('day')->orderBy('day')->toBase()->get()
            ->map(fn ($row) => ['day' => Carbon::parse($row->day)->format('d/m'), 'cents' => (int) $row->cents, 'total' => Money::format((int) $row->cents), 'orders' => (int) $row->orders]);

        $items = DB::table('order_items')->whereIn('order_id', $ids);

        return [
            'revenue' => Money::format($revenue),
            'orders' => $count,
            'ticket' => Money::format($count > 0 ? intdiv($revenue, $count) : 0),
            'methods' => $byMethod->map(fn ($total, $method) => [
                'method' => PaymentMethod::from($method)->label(),
                'percent' => round($total * 100 / $methodTotal),
            ])->values(),
            'daily' => $daily,
            'topProducts' => (clone $items)->selectRaw('product_name AS name, SUM(quantity) AS qty')->groupBy('product_name')->orderByDesc('qty')->limit(5)->get(),
            'topSizes' => (clone $items)->selectRaw('size AS name, SUM(quantity) AS qty')->groupBy('size')->orderByDesc('qty')->limit(5)->get(),
            'topBrands' => (clone $items)
                ->join('variants', 'variants.id', '=', 'order_items.variant_id')
                ->join('product_colors', 'product_colors.id', '=', 'variants.product_color_id')
                ->join('products', 'products.id', '=', 'product_colors.product_id')
                ->join('brands', 'brands.id', '=', 'products.brand_id')
                ->selectRaw('brands.name AS name, SUM(order_items.quantity) AS qty')->groupBy('brands.name')->orderByDesc('qty')->limit(5)->get(),
        ];
    }

    /** @return list<array{label: string, count: int, href: string}> */
    private static function alerts(Settings $settings): array
    {
        $alerts = [
            ['label' => 'Pedidos pagos aguardando separação', 'count' => Order::query()->where('status', OrderStatus::Paid)->count(), 'href' => '/admin/pedidos?status=paid'],
            ['label' => 'Pagamentos em análise', 'count' => Payment::query()->where('status', PaymentStatus::InProcess)->count(), 'href' => '/admin/pedidos?status=pending_payment'],
            ['label' => 'SKUs com estoque baixo', 'count' => Variant::query()->whereRaw('CAST(stock AS SIGNED) - CAST(reserved AS SIGNED) <= ?', [$settings->int('low_stock_threshold')])->count(), 'href' => '/admin/estoque?baixo=1'],
            ['label' => 'Avaliações para moderar', 'count' => Review::query()->where('status', ReviewStatus::Pending)->count(), 'href' => '/admin/avaliacoes'],
            ['label' => 'Trocas e devoluções pendentes', 'count' => ReturnRequest::query()->whereIn('status', [ReturnStatus::Requested, ReturnStatus::InTransit])->count(), 'href' => '/admin/trocas'],
            ['label' => 'Falhas na fila (webhooks, e-mails)', 'count' => DB::table('failed_jobs')->count(), 'href' => '/horizon/failed'],
        ];

        return array_values(array_filter($alerts, fn (array $alert) => $alert['count'] > 0));
    }
}
