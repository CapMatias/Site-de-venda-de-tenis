<?php

namespace App\Http\Controllers\Store;

use App\Exceptions\CouponRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\ApplyCouponRequest;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartCouponController extends Controller
{
    public function store(ApplyCouponRequest $request, CartService $carts, CartSummary $summary): RedirectResponse
    {
        $cart = $carts->current($request);
        if ($cart === null || $cart->items()->doesntExist()) {
            return back()->withErrors(['code' => 'Adicione produtos ao carrinho antes de usar um cupom.']);
        }

        try {
            $result = $summary->applyCoupon($cart, $request->string('code')->toString(), $request->user());
        } catch (CouponRejected $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        return back()->with('success', "Cupom aplicado: {$result->label()}.");
    }

    public function destroy(Request $request, CartService $carts): RedirectResponse
    {
        $carts->current($request)?->update(['coupon_code' => null]);

        return back();
    }
}
