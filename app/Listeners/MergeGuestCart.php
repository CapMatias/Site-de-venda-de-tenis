<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Auth\Events\Login;

/** Carrinho de visitante é mesclado ao do cliente no login (docs/03 §3.6). */
class MergeGuestCart
{
    public function __construct(private CartService $carts) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User && app()->bound('request')) {
            $this->carts->mergeGuestCart(request(), $event->user);
        }
    }
}
