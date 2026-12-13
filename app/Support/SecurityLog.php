<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Support/SecurityLog.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the support class code.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the security requirement behind it (cookie scoped to the app
 *     folder, re-encoded and size-limited uploads, a structured security log). I also
 *     reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Writes one security event to storage/logs/security-YYYY-MM-DD.log as a JSON line:
 * the action, its outcome, when (UTC), who (user id and role), from where (IP) and
 * what (path), plus any extra details. Never pass passwords, tokens or card data.
 */
class SecurityLog
{
    public static function record(string $action, string $outcome = 'success', array $details = []): void
    {
        $request = request();
        $user = Auth::user();

        Log::channel('security')->info($action, [
            'outcome' => $outcome,
            'at_utc' => now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'user_id' => $user?->id,
            'role' => $user?->role?->value,
            'ip' => $request?->ip(),
            'method' => $request?->method(),
            'path' => $request ? '/'.ltrim($request->path(), '/') : null,
            ...$details,
        ]);
    }
}
