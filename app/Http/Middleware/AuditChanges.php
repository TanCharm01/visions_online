<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Middleware/AuditChanges.php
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

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every change made in the admin and stylist areas (anything that isn't a
 * GET): who did what, to which record, and whether it worked. Covers approvals,
 * commission and price changes, booking status changes and payouts.
 */
class AuditChanges
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe()) {
            $route = $request->route();
            $target = collect($route?->parameters() ?? [])
                ->map(fn ($p) => is_object($p) && method_exists($p, 'getRouteKey') ? class_basename($p).':'.$p->getRouteKey() : (is_scalar($p) ? $p : null))
                ->filter()->values()->all();
            $failed = $response->getStatusCode() >= 400 || $request->session()->has('errors');

            SecurityLog::record($route?->getName() ?? 'unnamed', $failed ? 'failure' : 'success', [
                'target' => $target,
                'status' => $response->getStatusCode(),
                // Field names only, never values: they can hold personal data.
                'fields' => array_values(array_diff(array_keys($request->except(['_token', '_method'])), ['password', 'password_confirmation', 'current_password'])),
            ]);
        }

        return $response;
    }
}
