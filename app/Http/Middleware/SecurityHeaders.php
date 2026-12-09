<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers and Content-Security-Policy (docs/08). Inline scripts need the per-request nonce
 * (Vite tags and Ziggy's @routes get it); third parties are only the ones the store really loads.
 */
class SecurityHeaders
{
    private const MERCADO_PAGO = 'https://*.mercadopago.com https://*.mercadolibre.com https://*.mercadolivre.com https://*.mlstatic.com';

    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);
        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // The Vite dev server injects its own scripts and websocket; CSP is enforced on built assets only.
        if (! Vite::isRunningHot()) {
            $headers->set('Content-Security-Policy', $this->policy(Vite::cspNonce()));
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $mp = self::MERCADO_PAGO;

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}' https://www.googletagmanager.com https://connect.facebook.net https://challenges.cloudflare.com {$mp}",
            "style-src 'self' 'unsafe-inline' {$mp}",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data: {$mp}",
            "connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com https://www.facebook.com https://connect.facebook.net {$mp}",
            "frame-src 'self' https://www.facebook.com https://challenges.cloudflare.com {$mp}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }
}
