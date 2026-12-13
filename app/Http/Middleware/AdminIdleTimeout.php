<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Middleware/AdminIdleTimeout.php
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
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admins are signed out after a shorter idle time than everyone else
 * (config visions.security.admin_idle_minutes), so an admin session left open on a
 * shared computer can't be picked up later. Checked on the server, per request.
 */
class AdminIdleTimeout
{
    public const KEY = 'admin_last_activity';

    public function handle(Request $request, Closure $next): Response
    {
        $limit = (int) config('visions.security.admin_idle_minutes', 30) * 60;
        $last = (int) $request->session()->get(self::KEY, 0);

        if ($last > 0 && time() - $last > $limit) {
            \App\Support\SecurityLog::record('admin_idle_timeout', 'success');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('login'))
                ->with('status', 'You were signed out after '.intdiv($limit, 60).' minutes without activity. Please log in again.');
        }

        $request->session()->put(self::KEY, time());

        return $next($request);
    }
}
