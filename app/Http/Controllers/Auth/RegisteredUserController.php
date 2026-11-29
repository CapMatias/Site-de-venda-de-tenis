<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'cpf' => $data['cpf'],
            'phone' => $data['phone'],
            'birth_date' => $data['birth_date'] ?? null,
            'password' => $data['password'], // hashed by the model cast (argon2id)
            'marketing_opt_in' => $data['marketing_opt_in'],
            'marketing_opt_in_at' => $data['marketing_opt_in'] ? now() : null,
            'terms_accepted_at' => now(),
            'terms_version' => config('store.terms_version'),
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Back to where the shopper was (e.g. checkout) without losing the cart.
        return redirect()->intended(route('dashboard', absolute: false));
    }
}
