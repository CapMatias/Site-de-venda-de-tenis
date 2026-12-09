<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Account\AnonymizeUser;
use App\Actions\Account\ExportUserData;
use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\Order;
use App\Models\User;
use App\Services\Audit;
use App\Services\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q'));
        $digits = preg_replace('/\D/', '', $q);

        $customers = User::query()
            ->where('is_staff', false)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")
                ->when($digits !== '', fn ($w) => $w->orWhere('cpf', 'like', "%{$digits}%"))))
            ->withCount('orders')
            ->withSum(['orders as spent_cents' => fn ($o) => $o->whereIn('status', DashboardController::SOLD)], 'total_cents')
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'since' => $u->created_at?->format('d/m/Y'),
                'orders' => $u->orders_count,
                'spent' => Money::format((int) $u->getAttribute('spent_cents')),
            ]);

        return Inertia::render('Admin/Customers/Index', ['customers' => $customers, 'filters' => ['q' => $q]]);
    }

    public function show(User $customer): Response
    {
        abort_if($customer->is_staff, 404);
        Audit::log('customer.viewed', $customer); // docs/08: staff access to personal data is logged
        $customer->load(['addresses', 'orders' => fn ($q) => $q->latest('id')]);

        return Inertia::render('Admin/Customers/Show', [
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'cpf' => $customer->cpf,
                'phone' => $customer->phone,
                'since' => $customer->created_at?->format('d/m/Y'),
                'marketing' => (bool) $customer->marketing_opt_in,
                'spent' => Money::format((int) $customer->orders->whereIn('status.value', DashboardController::SOLD)->sum('total_cents')),
            ],
            'addresses' => $customer->addresses->map(fn ($a) => "{$a->street}, {$a->number} - {$a->neighborhood}, {$a->city}/{$a->state} - CEP {$a->cep}"),
            'orders' => $customer->orders->map(fn (Order $o) => [
                'id' => $o->id,
                'number' => $o->number,
                'date' => $o->created_at?->format('d/m/Y'),
                'status' => $o->status->label(),
                'total' => Money::format($o->total_cents),
            ]),
            'consents' => Consent::query()->where('user_id', $customer->id)->latest('id')->get()->map(fn (Consent $c) => [
                'date' => $c->created_at?->format('d/m/Y H:i'),
                'categories' => implode(', ', $c->categories ?? []),
                'version' => $c->version,
            ]),
        ]);
    }

    public function export(User $customer, ExportUserData $export): JsonResponse
    {
        abort_if($customer->is_staff, 404);
        Audit::log('customer.exported', $customer);

        return response()->json($export->handle($customer), 200, [
            'Content-Disposition' => "attachment; filename=cliente-{$customer->id}.json",
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function anonymize(Request $request, User $customer, AnonymizeUser $anonymize): RedirectResponse
    {
        abort_if($customer->is_staff, 404);
        $request->validate(['confirm' => ['required', 'in:ANONIMIZAR']]);
        $anonymize->handle($customer);
        Audit::log('customer.anonymized', $customer);

        return to_route('admin.customers.index')->with('success', 'Dados pessoais apagados. Os pedidos foram mantidos.');
    }
}
