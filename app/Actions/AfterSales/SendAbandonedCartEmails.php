<?php

namespace App\Actions\AfterSales;

use App\Mail\AbandonedCartMail;
use App\Models\Cart;
use Illuminate\Support\Facades\Mail;

/**
 * Abandoned cart, 1 h and 24 h after the last activity, only with marketing opt-in (docs/05 §5.7).
 * Buying empties the cart and new activity resets the counter, so it stops by itself.
 */
class SendAbandonedCartEmails
{
    public function __invoke(): int
    {
        $sent = 0;

        // Stage 2 first: a cart that gets stage 1 in this run must not also get stage 2 right after it.
        foreach ([2 => now()->subDay(), 1 => now()->subHour()] as $stage => $quietSince) {
            Cart::query()
                ->whereNotNull('user_id')
                ->where('abandoned_emails', $stage - 1)
                ->where('last_activity_at', '<=', $quietSince)
                ->has('items')
                ->whereHas('user', fn ($user) => $user->where('marketing_opt_in', true))
                ->with('user')
                ->eachById(function (Cart $cart) use ($stage, &$sent) {
                    Mail::to($cart->user)->queue(new AbandonedCartMail($cart, $stage));
                    $cart->update(['abandoned_emails' => $stage, 'abandoned_notified_at' => now()]);
                    $sent++;
                });
        }

        return $sent;
    }
}
