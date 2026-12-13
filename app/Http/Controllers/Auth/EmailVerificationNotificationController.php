<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Auth/EmailVerificationNotificationController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the small changes to this Breeze controller (redirecting to each
 *     role's home page).
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove where each role lands after verifying and the decision to
 *     keep email verification. I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended($request->user()->homeUrl());
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent to your email.');
    }
}
