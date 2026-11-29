<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AddressController extends Controller
{
    private const MAX_ADDRESSES = 10;

    public function index(Request $request): Response
    {
        return Inertia::render('Account/Addresses', [
            'addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get(),
            'states' => AddressRequest::STATES,
            'max' => self::MAX_ADDRESSES,
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->addresses()->count() >= self::MAX_ADDRESSES) {
            return back()->with('error', 'Você atingiu o limite de '.self::MAX_ADDRESSES.' endereços. Exclua um para adicionar outro.');
        }

        DB::transaction(function () use ($user, $request) {
            $address = $user->addresses()->create($request->validated());
            $this->settleDefault($user, $address, (bool) $request->validated('is_default'));
        });

        return back()->with('success', 'Endereço salvo.');
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        DB::transaction(function () use ($request, $address) {
            $address->update($request->validated());
            $this->settleDefault($request->user(), $address, (bool) $request->validated('is_default'));
        });

        return back()->with('success', 'Endereço atualizado.');
    }

    public function makeDefault(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);
        DB::transaction(fn () => $this->settleDefault($request->user(), $address, true));

        return back()->with('success', 'Endereço padrão alterado.');
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        DB::transaction(function () use ($request, $address) {
            $address->delete();
            $this->settleDefault($request->user(), null, false);
        });

        return back()->with('success', 'Endereço excluído.');
    }

    /** Exactly one default address whenever the customer has any. */
    private function settleDefault(User $user, ?Address $address, bool $makeDefault): void
    {
        if ($address && $makeDefault) {
            $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            $address->forceFill(['is_default' => true])->save();

            return;
        }

        if (! $user->addresses()->where('is_default', true)->exists()) {
            $user->addresses()->oldest()->first()?->forceFill(['is_default' => true])->save();
        }
    }
}
