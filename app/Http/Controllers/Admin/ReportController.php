<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Csv;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public const REPORTS = [
        'vendas-periodo' => 'Vendas por dia',
        'vendas-produto' => 'Vendas por produto',
        'vendas-marca' => 'Vendas por marca',
        'vendas-tamanho' => 'Vendas por tamanho',
        'vendas-pagamento' => 'Vendas por meio de pagamento',
        'vendas-uf' => 'Vendas por UF',
        'cupons' => 'Cupons usados',
        'buscas-sem-resultado' => 'Buscas sem resultado',
        'carrinhos-abandonados' => 'Carrinhos abandonados e recuperados',
        'conciliacao' => 'Conciliação de pagamentos',
        'equipe' => 'Produtividade da equipe',
    ];

    // Brazil has no daylight saving time since 2019.
    private const LOCAL = "CONVERT_TZ(%s, '+00:00', '-03:00')";

    public function index(): Response
    {
        return Inertia::render('Admin/Reports', [
            'reports' => self::REPORTS,
            'from' => now(MarketingController::TZ)->subDays(29)->toDateString(),
            'to' => now(MarketingController::TZ)->toDateString(),
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($data['from'], MarketingController::TZ)->startOfDay()->utc();
        $to = Carbon::parse($data['to'], MarketingController::TZ)->endOfDay()->utc();

        [$header, $rows] = $this->build($report, $from, $to);

        return Csv::download("{$report}-{$data['from']}-a-{$data['to']}.csv", $header, $rows);
    }

    /** @return array{0: list<string>, 1: iterable<array<int, mixed>>} */
    private function build(string $report, Carbon $from, Carbon $to): array
    {
        $sold = fn (): Builder => DB::table('orders')->whereIn('orders.status', DashboardController::SOLD)->whereBetween('orders.created_at', [$from, $to]);
        $items = fn (): Builder => $sold()->join('order_items', 'order_items.order_id', '=', 'orders.id');
        $money = fn (int|string|null $cents): string => number_format(((int) $cents) / 100, 2, ',', '');
        $sales = fn (Builder $q, string $label) => [[$label, 'Pedidos', 'Peças', 'Receita (R$)'],
            $q->selectRaw('COUNT(DISTINCT orders.id) AS orders, SUM(order_items.quantity) AS pieces, SUM(order_items.quantity * order_items.unit_cents) AS cents')
                ->orderByDesc('cents')->get()->map(fn ($r) => [$r->label, $r->orders, $r->pieces, $money($r->cents)])];

        return match ($report) {
            'vendas-periodo' => [['Dia', 'Pedidos', 'Receita (R$)', 'Descontos (R$)', 'Frete (R$)'],
                $sold()->selectRaw('DATE('.sprintf(self::LOCAL, 'orders.created_at').') AS day, COUNT(*) AS orders, SUM(total_cents) AS total, SUM(discount_cents + pix_discount_cents) AS discount, SUM(shipping_cents) AS shipping')
                    ->groupBy('day')->orderBy('day')->get()->map(fn ($r) => [Carbon::parse($r->day)->format('d/m/Y'), $r->orders, $money($r->total), $money($r->discount), $money($r->shipping)])],
            'vendas-produto' => $sales($items()->selectRaw("CONCAT(order_items.product_name, ' - ', order_items.color_name) AS label")->groupBy('label'), 'Produto'),
            'vendas-marca' => $sales($items()->join('variants', 'variants.id', '=', 'order_items.variant_id')
                ->join('product_colors', 'product_colors.id', '=', 'variants.product_color_id')
                ->join('products', 'products.id', '=', 'product_colors.product_id')
                ->join('brands', 'brands.id', '=', 'products.brand_id')
                ->selectRaw('brands.name AS label')->groupBy('label'), 'Marca'),
            'vendas-tamanho' => $sales($items()->selectRaw('order_items.size AS label')->groupBy('label'), 'Tamanho'),
            'vendas-pagamento' => [['Meio de pagamento', 'Pedidos', 'Receita (R$)'],
                $sold()->join('payments', fn ($j) => $j->on('payments.order_id', '=', 'orders.id')->where('payments.status', 'approved'))
                    ->selectRaw('payments.method AS method, COUNT(DISTINCT orders.id) AS orders, SUM(payments.amount_cents) AS cents')
                    ->groupBy('method')->orderByDesc('cents')->get()->map(fn ($r) => [$r->method, $r->orders, $money($r->cents)])],
            'vendas-uf' => [['UF', 'Pedidos', 'Receita (R$)'],
                $sold()->selectRaw("JSON_UNQUOTE(JSON_EXTRACT(shipping_address, '$.state')) AS uf, COUNT(*) AS orders, SUM(total_cents) AS cents")
                    ->groupBy('uf')->orderByDesc('cents')->get()->map(fn ($r) => [$r->uf, $r->orders, $money($r->cents)])],
            'cupons' => [['Cupom', 'Pedidos', 'Desconto (R$)', 'Receita (R$)'],
                $sold()->whereNotNull('coupon_code')->selectRaw('coupon_code, COUNT(*) AS orders, SUM(discount_cents) AS discount, SUM(total_cents) AS cents')
                    ->groupBy('coupon_code')->orderByDesc('orders')->get()->map(fn ($r) => [$r->coupon_code, $r->orders, $money($r->discount), $money($r->cents)])],
            'buscas-sem-resultado' => [['Termo', 'Buscas', 'Última'],
                DB::table('search_logs')->where('results_count', 0)->whereBetween('created_at', [$from, $to])
                    ->selectRaw('LOWER(term) AS t, COUNT(*) AS total, MAX(created_at) AS last')->groupBy('t')->orderByDesc('total')->limit(1000)->get()
                    ->map(fn ($r) => [$r->t, $r->total, Carbon::parse($r->last)->setTimezone(MarketingController::TZ)->format('d/m/Y H:i')])],
            'carrinhos-abandonados' => [['Cliente', 'Avisado em', 'E-mails enviados', 'Recuperado'],
                DB::table('carts')->join('users', 'users.id', '=', 'carts.user_id')->whereBetween('carts.abandoned_notified_at', [$from, $to])
                    ->selectRaw('users.email, carts.abandoned_notified_at AS notified, carts.abandoned_emails AS emails, EXISTS(SELECT 1 FROM orders o WHERE o.user_id = carts.user_id AND o.created_at >= carts.abandoned_notified_at) AS recovered')
                    ->orderBy('notified')->get()->map(fn ($r) => [$r->email, Carbon::parse($r->notified)->setTimezone(MarketingController::TZ)->format('d/m/Y H:i'), $r->emails, $r->recovered ? 'Sim' : 'Não'])],
            'conciliacao' => [['Pedido', 'Status do pedido', 'Id no gateway', 'Meio', 'Status do pagamento', 'Valor (R$)', 'Estornado (R$)', 'Data'],
                DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')->whereBetween('payments.created_at', [$from, $to])
                    ->selectRaw('orders.number, orders.status AS order_status, payments.provider_id, payments.method, payments.status, payments.amount_cents, payments.created_at, (SELECT COALESCE(SUM(amount_cents), 0) FROM refunds WHERE refunds.payment_id = payments.id) AS refunded')
                    ->orderBy('payments.id')->get()->map(fn ($r) => [$r->number, $r->order_status, $r->provider_id, $r->method, $r->status, $money($r->amount_cents), $money($r->refunded), Carbon::parse($r->created_at)->setTimezone(MarketingController::TZ)->format('d/m/Y H:i')])],
            default => [['Pessoa', 'Ação', 'Quantidade'],
                DB::table('audit_logs')->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')->whereBetween('audit_logs.created_at', [$from, $to])
                    ->selectRaw("COALESCE(users.name, 'Sistema') AS who, audit_logs.action, COUNT(*) AS total")
                    ->groupBy('who', 'audit_logs.action')->orderBy('who')->orderByDesc('total')->get()->map(fn ($r) => [$r->who, $r->action, $r->total])],
        };
    }
}
