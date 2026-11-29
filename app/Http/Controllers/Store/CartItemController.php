<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\User;
use App\Models\Variant;
use App\Services\Cart\CartService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartItemController extends Controller
{
    public function __construct(private CartService $carts) {}

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $variant = Variant::query()->with('color.product')->findOrFail($request->integer('variant_id'));
        $this->carts->add($this->carts->currentOrCreate($request), $variant, $request->integer('quantity'));

        // "Comprar" goes straight to the cart; "Adicionar ao carrinho" stays and opens the mini-cart.
        return $request->boolean('comprar') ? redirect()->route('cart.show') : back();
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse
    {
        abort_unless($this->carts->owns($request, $item), 404);

        if ($request->filled('variant_id')) {
            $this->carts->changeSize($item, Variant::query()->with('color.product')->findOrFail($request->integer('variant_id')));
        } else {
            $this->carts->setQuantity($item, $request->integer('quantity'));
        }

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        abort_unless($this->carts->owns($request, $item), 404);
        $this->carts->remove($item);

        return back()->with('success', 'Item removido do carrinho.');
    }

    public function moveToWishlist(Request $request, CartItem $item, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($this->carts->owns($request, $item), 404);
        $this->carts->moveToWishlist($item, $user);

        return back()->with('success', 'Item movido para os favoritos.');
    }
}
