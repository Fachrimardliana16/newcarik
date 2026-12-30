<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Hardened security headers applied to every response.
     *
     * CSP is intentionally NOT set here: the app still loads Tailwind and
     * fonts from a CDN in a few Blade views. Add a CSP once those are
     * self-hosted (see qa/02-laporan-qa-security-kualitas.md, SEC-08).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(self), microphone=(), geolocation=(), payment=(), usb=()'
        );

        // Only meaningful over TLS; harmless (and ignored) on plain HTTP.
        if ($request->isSecure()) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        // Authenticated document downloads must never be cached by a proxy.
        if ($request->routeIs('file.download')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
