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
            'lastOrder' => ($last = $user->orders()->latest('id')->first()) ? [
                'number' => $last->number,
                'status' => $last->status->label(),
            ] : null,
            'counts' => [
                'orders' => $user->orders()->count(),
                'addresses' => $user->addresses()->count(),
                'wishlist' => $user->wishlists()->count(),
            ],
            'missingCheckoutData' => ! $user->cpf || ! $user->phone,
        ]);
    }
}
