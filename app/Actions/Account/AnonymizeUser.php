<?php

namespace App\Actions\Account;

use App\Models\StockAlert;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * LGPD account deletion (docs/08): personal data is erased, orders stay for the
 * 5-year tax retention period, linked to an anonymous record.
 */
class AnonymizeUser
{
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            StockAlert::query()->where('user_id', $user->id)->orWhere('email', $user->email)->delete();
            $user->addresses()->delete();
            $user->wishlists()->delete();
            $user->cart()->delete();

            $user->forceFill([
                'name' => 'Cliente removido',
                'email' => "removido+{$user->id}@anonimizado.invalid",
                'cpf' => null,
                'phone' => null,
                'birth_date' => null,
                'google_id' => null,
                'password' => Str::random(64),
                'remember_token' => null,
                'two_factor_secret' => null,
                'marketing_opt_in' => false,
                'marketing_opt_in_at' => null,
            ])->save();

            $user->delete(); // soft delete keeps the id for orders
        });
    }
}
