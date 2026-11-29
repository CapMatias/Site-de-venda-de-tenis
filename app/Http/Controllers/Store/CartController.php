<?php

namespace App\Http\Controllers\Store;

use App\Enums\ShippingService;
use App\Http\Controllers\Controller;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    /** Session key with the shipping service the customer picked in the cart. */
    public const SERVICE_KEY = 'cart.shipping_service';

    public function show(Request $request, CartService $carts, CartSummary $summary): Response
    {
        return Inertia::render('Store/Cart', [
            'summary' => $summary->build(
                $carts->current($request),
                $request->user(),
                $carts->lastCep($request),
                ShippingService::tryFrom((string) $request->session()->get(self::SERVICE_KEY)),
            ),
        ]);
    }
}
