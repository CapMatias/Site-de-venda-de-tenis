<?php

namespace App\Actions\Account;

use App\Models\Consent;
use App\Models\Review;
use App\Models\User;

/** "Baixar meus dados" (LGPD art. 18): everything we store about the customer, as JSON. */
class ExportUserData
{
    /** @return array<string, mixed> */
    public function handle(User $user): array
    {
        $user->loadMissing(['addresses', 'wishlists.product:id,name,slug', 'orders.items', 'orders.events']);

        return [
            'gerado_em' => now()->toIso8601String(),
            'conta' => [
                'nome' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf,
                'celular' => $user->phone,
                'data_nascimento' => $user->birth_date?->toDateString(),
                'login_google' => $user->google_id !== null,
                'criada_em' => $user->created_at?->toIso8601String(),
                'email_verificado_em' => $user->email_verified_at?->toIso8601String(),
                'termos_aceitos_em' => $user->terms_accepted_at?->toIso8601String(),
                'versao_termos' => $user->terms_version,
                'aceita_marketing' => $user->marketing_opt_in,
                'marketing_aceito_em' => $user->marketing_opt_in_at?->toIso8601String(),
            ],
            'enderecos' => $user->addresses->map->only(['label', 'recipient', 'cep', 'street', 'number', 'complement', 'neighborhood', 'city', 'state', 'is_default'])->all(),
            'favoritos' => $user->wishlists->map(fn ($w) => $w->product?->name)->filter()->values()->all(),
            'pedidos' => $user->orders->map(fn ($o) => [
                'numero' => $o->number,
                'status' => $o->status->label(),
                'total' => $o->total_cents / 100,
                'data' => $o->created_at?->toIso8601String(),
                'itens' => $o->items->map->only(['product_name', 'color_name', 'size', 'quantity', 'unit_cents'])->all(),
            ])->all(),
            'avaliacoes' => $user->hasMany(Review::class)->get(['product_id', 'rating', 'title', 'body', 'created_at'])->toArray(),
            'consentimentos' => Consent::query()->where('user_id', $user->id)->get(['categories', 'version', 'created_at'])->toArray(),
        ];
    }
}
