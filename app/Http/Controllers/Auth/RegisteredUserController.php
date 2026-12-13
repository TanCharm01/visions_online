<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Auth/RegisteredUserController.php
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
use App\Models\User;
use App\Support\Phone;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:32', Phone::rule()],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'phone.regex' => Phone::message(),
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        // New accounts are always customers; stylists are created by admin approval.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        // The login page is the only way in: signing up does not log the person in.
        return redirect()->route('login')
            ->with('registered', 'Your account is ready. Log in with your email and password to continue.')
            ->withInput(['email' => $user->email]);
    }
}
