<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Auth/OtherSessionsController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the controller action that signs out the user's other devices.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the requirement for this control, its throttle and the
 *     security-log entry it writes. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Auth;

use App\Auth\UserSessions;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Sign out other devices": ends every session of this account except this browser's. */
class OtherSessionsController extends Controller
{
    public function destroy(Request $request, UserSessions $sessions): RedirectResponse
    {
        $request->session()->regenerate();
        $ended = $sessions->endOthers($request->user(), $request->session()->getId());
        \App\Support\SecurityLog::record('signed_out_other_devices', 'success', ['sessions_ended' => $ended]);

        return back()->with('status', $ended > 0
            ? 'Signed out of '.$ended.' other '.str('device')->plural($ended).'.'
            : 'You are not signed in anywhere else.');
    }
}
