<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continuar com o Google" (docs/03 §3.7). Google-only accounts have no password;
 * CPF and phone are completed at the first checkout (Phase 4).
 */
class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirect
    {
        abort_unless(filled(config('services.google.client_id')), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(filled(config('services.google.client_id')), 404);

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->fail('Não foi possível entrar com o Google. Tente novamente.');
        }

        $email = mb_strtolower((string) $google->getEmail());
        $verified = (bool) ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false);

        // Only a Google-verified address may be linked to an existing account with the same e-mail.
        if ($email === '' || ! $verified) {
            return $this->fail('Seu e-mail do Google não está verificado. Entre com e-mail e senha.');
        }

        $user = User::query()->where('google_id', $google->getId())->first()
            ?? User::query()->where('email', $email)->first();

        if ($user) {
            $user->forceFill(['google_id' => $google->getId()]);
            $user->email_verified_at ??= now();
            $user->save();
        } else {
            $user = User::query()->create([
                'name' => $google->getName() ?: $email,
                'email' => $email,
                'google_id' => $google->getId(),
                // Clickwrap: the Google button states that continuing accepts the Terms and Privacy policy.
                'terms_accepted_at' => now(),
                'terms_version' => config('store.terms_version'),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            event(new Registered($user));
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
