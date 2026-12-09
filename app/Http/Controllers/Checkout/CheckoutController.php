<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\Checkout\CreateOrder;
use App\Enums\ShippingService;
use App\Exceptions\CartChanged;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Store\CartController;
use App\Http\Requests\AddressRequest;
use App\Http\Requests\Checkout\CheckoutDeliveryRequest;
use App\Http\Requests\Checkout\CheckoutIdentityRequest;
use App\Models\Address;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Cart\CartSummary;
use App\Support\Cpf;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Checkout steps 1–2 and the review before payment (docs/05 §5.2). */
class CheckoutController extends Controller
{
    public const ADDRESS_KEY = 'checkout.address_id';

    public function __construct(private CartService $carts) {}

    public function show(Request $request, #[CurrentUser] User $user, CartSummary $summary): Response|RedirectResponse
    {
        $cart = $this->carts->current($request);
        if ($cart === null || $cart->items()->doesntExist()) {
            return redirect()->route('cart.show')->with('error', 'Seu carrinho está vazio.');
        }

        $addresses = $user->addresses()->orderByDesc('is_default')->orderBy('id')->get();
        $address = $this->address($request, $user);

        return Inertia::render('Checkout/Checkout', [
            'identity' => [
                'name' => $user->name,
                'email' => $user->email,
                'cpf' => $user->cpf ? Cpf::format($user->cpf) : null,
                'phone' => $user->phone,
            ],
            'addresses' => $addresses->map(fn (Address $a) => [
                ...$a->only(['id', 'label', 'recipient', 'street', 'number', 'complement', 'neighborhood', 'city', 'state']),
                'cep' => substr($a->cep, 0, 5).'-'.substr($a->cep, 5),
            ])->all(),
            'addressId' => $address?->id,
            'summary' => $summary->build($cart, $user, $address?->cep, $this->service($request)),
            'states' => AddressRequest::STATES,
        ]);
    }

    public function identify(CheckoutIdentityRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $user->update($request->validated());

        return back();
    }

    public function delivery(CheckoutDeliveryRequest $request): RedirectResponse
    {
        $request->session()->put(self::ADDRESS_KEY, $request->integer('address_id'));
        $request->session()->put(CartController::SERVICE_KEY, $request->input('service'));

        return back();
    }

    public function placeOrder(Request $request, #[CurrentUser] User $user, CreateOrder $createOrder): RedirectResponse
    {
        if (! $user->cpf || ! $user->phone) {
            return back()->withErrors(['cpf' => 'Complete seu CPF e celular para continuar.']);
        }
        $address = $this->address($request, $user);
        $cart = $this->carts->current($request);
        if ($address === null || $cart === null) {
            return back()->withErrors(['address_id' => 'Escolha um endereço de entrega.']);
        }

        try {
            $order = $createOrder($user, $cart, $address, $this->service($request), (string) $request->ip());
        } catch (CartChanged $e) {
            return redirect()->route('cart.show')->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.order', $order);
    }

    private function address(Request $request, User $user): ?Address
    {
        return $user->addresses()->find($request->session()->get(self::ADDRESS_KEY))
            ?? $user->addresses()->orderByDesc('is_default')->orderBy('id')->first();
    }

    private function service(Request $request): ?ShippingService
    {
        return ShippingService::tryFrom((string) $request->session()->get(CartController::SERVICE_KEY));
    }
}
