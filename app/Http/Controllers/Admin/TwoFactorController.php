<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureStaff;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/** Mandatory TOTP 2FA for the whole team (Fortify actions, our own screens). */
class TwoFactorController extends Controller
{
    public function setup(Request $request, EnableTwoFactorAuthentication $enable): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $codes = $request->session()->get('admin.recovery_codes');

        if ($user->hasEnabledTwoFactorAuthentication() && $codes === null) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->two_factor_secret === null) {
            $enable($user);
        }

        return Inertia::render('Admin/TwoFactorSetup', [
            'qr' => $codes === null ? $user->twoFactorQrCodeSvg() : null,
            'secret' => $codes === null ? decrypt((string) $user->two_factor_secret) : null,
            'recoveryCodes' => $codes,
        ]);
    }

    public function confirm(Request $request, ConfirmTwoFactorAuthentication $confirm): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        /** @var User $user */
        $user = $request->user();

        try {
            $confirm($user, preg_replace('/\s+/', '', $request->string('code')->toString()));
        } catch (ValidationException) {
            throw ValidationException::withMessages(['code' => 'Código inválido. Confira o horário do celular e tente de novo.']);
        }

        $this->pass($request, $user->refresh());
        $request->session()->flash('admin.recovery_codes', $user->recoveryCodes());

        return redirect()->route('admin.2fa.setup');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('admin.2fa.setup');
        }

        return Inertia::render('Admin/TwoFactorChallenge');
    }

    public function verify(Request $request, TwoFactorAuthenticationProvider $provider): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:30']]);
        /** @var User $user */
        $user = $request->user();
        $code = preg_replace('/\s+/', '', $request->string('code')->toString()) ?? '';

        $valid = ctype_digit($code)
            ? $provider->verify(decrypt((string) $user->two_factor_secret), $code)
            : in_array($code, $user->recoveryCodes(), true);
        if (! $valid) {
            throw ValidationException::withMessages(['code' => 'Código inválido.']);
        }
        if (! ctype_digit($code)) {
            $user->replaceRecoveryCode($code); // recovery codes are single-use
        }

        $this->pass($request, $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pass(Request $request, User $user): void
    {
        $request->session()->regenerate();
        $request->session()->put(EnsureStaff::SESSION_KEY, $user->two_factor_confirmed_at?->timestamp);
    }
}
