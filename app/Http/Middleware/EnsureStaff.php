<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /admin gate: active staff with confirmed 2FA that passed the challenge in this session.
 * "staff:setup" skips the 2FA checks (setup and challenge pages themselves).
 */
class EnsureStaff
{
    public const SESSION_KEY = 'admin.2fa_passed';

    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $user = $request->user();
        abort_unless($user !== null && $user->is_staff && $user->deactivated_at === null, 403);

        if ($mode === 'setup') {
            return $next($request);
        }
        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('admin.2fa.setup');
        }
        // Bound to the confirmation time, so resetting someone's 2FA also drops their pass.
        if ($request->session()->get(self::SESSION_KEY) !== $user->two_factor_confirmed_at?->timestamp) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('admin.2fa.challenge');
        }

        return $next($request);
    }
}
