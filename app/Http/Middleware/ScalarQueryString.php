<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Middleware/ScalarQueryString.php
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
use Symfony\Component\HttpFoundation\Response;

/**
 * Links only ever carry plain values (?tab=profile, ?date=2026-12-03). A tampered link
 * like ?tab[]=x would otherwise reach code that expects text. Lists are dropped from
 * the query string, except the few parameters that are lists by design.
 */
class ScalarQueryString
{
    /** Query parameters that are lists on purpose (add-ons picked on the booking page). */
    private const LISTS = ['addons'];

    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query->all();
        $clean = [];
        foreach ($query as $key => $value) {
            if (! is_array($value)) {
                $clean[$key] = $value;
            } elseif (in_array($key, self::LISTS, true)) {
                $clean[$key] = array_values(array_filter($value, 'is_scalar'));
            }
        }

        if ($clean !== $query) {
            $request->query->replace($clean);
        }

        return $next($request);
    }
}
