<?php

namespace App\Listeners;

use App\Http\Controllers\Account\WishlistController;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Events\Login;

/** Completes the "favoritar" a guest started before logging in (docs/03 §3.10). */
class ProcessPendingWishlist
{
    public function handle(Login $event): void
    {
        if (! app()->bound('session') || ! $event->user instanceof User) {
            return;
        }

        $productId = session()->pull(WishlistController::PENDING_KEY);

        if ($productId && Product::query()->active()->whereKey($productId)->exists()) {
            $event->user->wishlists()->firstOrCreate(['product_id' => $productId]);
        }
    }
}
