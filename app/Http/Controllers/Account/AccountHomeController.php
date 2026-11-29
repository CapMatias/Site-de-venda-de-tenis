<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountHomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Dashboard', [
            // Last order summary arrives with orders in Phase 4/5.
            'counts' => [
                'addresses' => $user->addresses()->count(),
                'wishlist' => $user->wishlists()->count(),
            ],
            'missingCheckoutData' => ! $user->cpf || ! $user->phone,
        ]);
    }
}
