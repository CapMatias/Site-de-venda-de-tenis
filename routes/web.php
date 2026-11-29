<?php

use App\Http\Controllers\Account\AccountHomeController;
use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\WishlistController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CartCouponController;
use App\Http\Controllers\Store\CartItemController;
use App\Http\Controllers\Store\CartShippingController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CepController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PlaceholderImageController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SearchSuggestionController;
use App\Http\Controllers\Store\ShippingQuoteController;
use App\Http\Controllers\Store\StockAlertController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Catalog (docs/03 §3.2–3.5)
Route::get('/busca', [CatalogController::class, 'search'])->name('search');
Route::get('/busca/sugestoes', SearchSuggestionController::class)->middleware('throttle:60,1')->name('search.suggest');
Route::get('/marcas', [CatalogController::class, 'brands'])->name('brands.index');
Route::get('/marca/{brand:slug}', [CatalogController::class, 'brand'])->name('catalog.brand');
Route::get('/produto/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::post('/avise-me', [StockAlertController::class, 'store'])->middleware('throttle:10,1')->name('stock-alerts.store');

Route::get('/placeholder/tenis/{hex}/{shot}.svg', [PlaceholderImageController::class, 'shoe'])
    ->whereIn('shot', ['1', '2', '3'])->where('hex', '[0-9A-Fa-f]{6}')->name('placeholder.shoe');
Route::get('/placeholder/banner/{hex}/{format}.svg', [PlaceholderImageController::class, 'banner'])
    ->whereIn('format', ['desktop', 'mobile'])->where('hex', '[0-9A-Fa-f]{6}')->name('placeholder.banner');

// Address lookup by CEP (docs/03 §3.8)
Route::get('/cep/{cep}', CepController::class)->where('cep', '[0-9]{5}-?[0-9]{3}')->middleware('throttle:30,1')->name('cep.show');

// Wishlist: guests are sent to login and the item is added right after (docs/03 §3.10)
Route::post('/favoritos/{product:slug}', [WishlistController::class, 'toggle'])->middleware('throttle:30,1')->name('wishlist.toggle');

// Cart and shipping (docs/03 §3.6, docs/05 §5.1) — never cached
Route::get('/carrinho', [CartController::class, 'show'])->name('cart.show');
Route::post('/carrinho/itens', [CartItemController::class, 'store'])->middleware('throttle:30,1')->name('cart.items.store');
Route::patch('/carrinho/itens/{item}', [CartItemController::class, 'update'])->middleware('throttle:60,1')->name('cart.items.update');
Route::delete('/carrinho/itens/{item}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
Route::post('/carrinho/itens/{item}/favoritos', [CartItemController::class, 'moveToWishlist'])->middleware('auth')->name('cart.items.wishlist');
Route::post('/carrinho/cupom', [CartCouponController::class, 'store'])->middleware('throttle:10,1')->name('cart.coupon.store');
Route::delete('/carrinho/cupom', [CartCouponController::class, 'destroy'])->name('cart.coupon.destroy');
Route::post('/carrinho/frete', [CartShippingController::class, 'store'])->middleware('throttle:20,1')->name('cart.shipping.store');
Route::get('/frete', ShippingQuoteController::class)->middleware('throttle:20,1')->name('shipping.quote');

// Replaced by the checkout in Phase 4.
Route::get('/checkout', fn () => redirect()->route('cart.show')->with('error', 'O pagamento on-line estará disponível em breve.'))->name('checkout');

// Minha conta (docs/03 §3.7)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/conta', AccountHomeController::class)->name('dashboard');
    Route::get('/conta/dados', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/conta/dados', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/conta/dados', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/conta/dados/exportar', [ProfileController::class, 'export'])->middleware('throttle:5,1')->name('profile.export');

    Route::get('/conta/enderecos', [AddressController::class, 'index'])->name('addresses.index');
    Route::post('/conta/enderecos', [AddressController::class, 'store'])->name('addresses.store');
    Route::put('/conta/enderecos/{address}', [AddressController::class, 'update'])->name('addresses.update');
    Route::post('/conta/enderecos/{address}/padrao', [AddressController::class, 'makeDefault'])->name('addresses.default');
    Route::delete('/conta/enderecos/{address}', [AddressController::class, 'destroy'])->name('addresses.destroy');

    Route::get('/favoritos', [WishlistController::class, 'index'])->name('wishlist.index');
});

require __DIR__.'/auth.php';

// Must stay last: /masculino, /feminino, /infantil, /ofertas and /{category-slug}.
Route::get('/{segment}', [CatalogController::class, 'segment'])->where('segment', '[a-z0-9-]+')->name('catalog.segment');
