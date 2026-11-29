<?php

namespace App\Http\Controllers\Store;

use App\Actions\Shipping\QuoteShipping;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\ShippingQuoteRequest;
use App\Models\Variant;
use App\Services\Cart\CartService;
use Illuminate\Http\JsonResponse;

/** "Calcular frete" on the product page (docs/03 §3.5): PAC and SEDEX for one variant. */
class ShippingQuoteController extends Controller
{
    public function __invoke(ShippingQuoteRequest $request, QuoteShipping $quote, CartService $carts): JsonResponse
    {
        $variant = Variant::query()
            ->with('color.product')
            ->whereHas('color.product', fn ($query) => $query->active())
            ->findOrFail($request->integer('variant_id'));
        $quantity = max(1, $request->integer('quantity', 1));
        $cep = $request->string('cep')->toString();

        $carts->rememberCep($cep);
        $estimate = $quote($cep, [['variant' => $variant, 'quantity' => $quantity]], $variant->color->currentPriceCents() * $quantity);

        return response()->json($estimate->toArray());
    }
}
