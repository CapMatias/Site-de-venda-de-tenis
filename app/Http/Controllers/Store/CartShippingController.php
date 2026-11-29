<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\CartShippingRequest;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;

/** Stores the CEP (and the chosen service) — the cart page quotes and totals on the server. */
class CartShippingController extends Controller
{
    public function store(CartShippingRequest $request, CartService $carts): RedirectResponse
    {
        $carts->rememberCep($request->string('cep')->toString());
        $request->session()->put(CartController::SERVICE_KEY, $request->input('service'));

        return back();
    }
}
