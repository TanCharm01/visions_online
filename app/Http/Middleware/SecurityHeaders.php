<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Middleware/SecurityHeaders.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the middleware class and its handle() method.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the security requirement behind it (idle timeout, audit
 *     trail, browser security headers or rejecting tampered query strings), from my checklist
 *     and stress testing. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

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
