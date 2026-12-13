<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Auth/PasswordResetLinkController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the custom changes to this Breeze auth controller (security logging,
 *     role redirects, stronger validation, signing out other sessions).
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the account security policy: password rules (10+ characters,
 *     mixed case, number, symbol), the throttling, neutral reset messages and security emails.
 *     I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public const SENT = 'If an account uses that email, we have sent it a link to choose a new password. Check your inbox.';

    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // The same answer whether or not the email has an account (and whether or not
        // a link was sent a minute ago), so this form can't be used to find out who
        // is registered.
        $status = Password::sendResetLink($request->only('email'));
        \App\Support\SecurityLog::record('password_reset_requested', $status === Password::RESET_LINK_SENT ? 'success' : 'failure', ['email' => $request->input('email'), 'result' => $status]);

        return back()->with('status', self::SENT);
    }
}
