<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;

/** One-click unsubscribe from marketing e-mails (signed link, no login). */
class MarketingUnsubscribeController extends Controller
{
    public function __invoke(User $user): RedirectResponse
    {
        $user->update(['marketing_opt_in' => false, 'marketing_opt_in_at' => null]);

        return redirect()->route('home')->with('success', 'Pronto! Você não vai mais receber e-mails de ofertas.');
    }
}
