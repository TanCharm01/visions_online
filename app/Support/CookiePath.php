<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Support/CookiePath.php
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

/**
 * The cookie path for the app's own folder: "/~user/visions" for
 * http://host/~user/visions, "/" for an app at the root of its domain. On a shared
 * host this keeps the browser from sending Visions' cookies to other people's sites.
 */
final class CookiePath
{
    public static function for(?string $explicit, ?string $appUrl): string
    {
        if (filled($explicit)) {
            return $explicit;
        }

        return rtrim((string) parse_url((string) $appUrl, PHP_URL_PATH), '/') ?: '/';
    }
}
