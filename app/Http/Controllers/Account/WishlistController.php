<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Catalog\CatalogQuery;
use App\Services\Catalog\ProductPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Lista de desejos (docs/03 §3.10). */
class WishlistController extends Controller
{
    public const PENDING_KEY = 'wishlist.pending';

    public function index(Request $request, ProductPresenter $presenter): Response
    {
        $products = Product::query()->active()
            ->whereHas('wishlists', fn ($q) => $q->where('user_id', $request->user()->id))
            ->with(CatalogQuery::cardRelations())
            ->latest('products.updated_at')->get();

        return Inertia::render('Account/Wishlist', [
            'products' => $products->map(fn (Product $p) => $presenter->card($p))->all(),
        ]);
    }

    public function toggle(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        // Guest: remember the product, log in, and ProcessPendingWishlist adds it afterwards.
        if (! $request->user()) {
            $request->session()->put(self::PENDING_KEY, $product->id);
            $request->session()->put('url.intended', route('product.show', $product->slug));

            return redirect()->route('login')->with('status', 'Entre para salvar o tênis nos seus favoritos.');
        }

        $existing = $request->user()->wishlists()->where('product_id', $product->id)->first();
        $existing ? $existing->delete() : $request->user()->wishlists()->create(['product_id' => $product->id]);

        return back();
    }
}
