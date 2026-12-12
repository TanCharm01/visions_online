<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protections on every page:
 * - scripts only from this site or inline scripts carrying this response's random nonce
 *   (Vite, Livewire and @push('scripts') pick it up), so injected script can't run;
 *   'unsafe-eval' stays because Alpine evaluates its x-data/x-on expressions
 * - forms only post to this site (or hand over to Stripe Checkout)
 * - no framing (stops clickjacking the admin and studio buttons, even from pages on the same host)
 * - no MIME sniffing (an uploaded "photo" is never run as a script or page)
 * - only the origin goes out in the Referer header (booking and payment URLs stay private)
 * - no camera, microphone or location access
 * - pages for signed-in people are never stored by the browser or a shared cache
 * - private areas ask search engines not to index them
 */
class SecurityHeaders
{
    /** Paths search engines should never index. */
    public const PRIVATE_AREAS = ['admin', 'admin/*', 'studio', 'studio/*', 'account', 'account/*', 'book/*', 'bookings/*', 'payments/*', 'login', 'register', 'forgot-password', 'reset-password/*'];

    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "script-src 'self' 'nonce-{$nonce}' 'unsafe-eval'",
            "form-action 'self' https://checkout.stripe.com",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "object-src 'none'",
        ]));
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->user()) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->is(self::PRIVATE_AREAS)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
