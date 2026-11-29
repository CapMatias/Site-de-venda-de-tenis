<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockAlertRequest;
use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;

/** "Avise-me quando chegar" (docs/03 §3.10). The e-mail itself is sent by a queued job in Phase 5. */
class StockAlertController extends Controller
{
    public function store(StoreStockAlertRequest $request): RedirectResponse
    {
        StockAlert::query()->updateOrCreate(
            ['variant_id' => $request->integer('variant_id'), 'email' => mb_strtolower($request->string('email')->toString())],
            ['user_id' => $request->user()?->id, 'notified_at' => null],
        );

        return back()->with('success', 'Pronto! Avisaremos por e-mail quando este tamanho voltar.');
    }
}
