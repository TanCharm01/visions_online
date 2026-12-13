<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Customer/AccountController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the account page actions: show(), updateProfile() and destroy().
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove which details need the current password to change, the
 *     account deletion rules, and the cases found in testing. I also reviewed, tested and
 *     debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Customer;

use App\Auth\AccountDeletion;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Requests\Customer\UpdateProfileRequest;
use App\Notifications\AccountSecurityNotice;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public const TABS = ['upcoming' => 'Upcoming bookings', 'previous' => 'Previous bookings', 'profile' => 'Profile'];

    public function show(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'upcoming';
        $user = $request->user();

        $upcoming = $user->bookings()->upcoming()->with('stylist')->get();
        $previous = $tab === 'previous'
            ? $user->bookings()->whereNotIn('id', $upcoming->modelKeys())->with('stylist')->latest('starts_at')->limit(50)->get()
            : collect();

        return view('account.show', [
            'user' => $user,
            'deleteBlocker' => $tab === 'profile' ? app(AccountDeletion::class)->blocker($user) : null,
            'tab' => $tab,
            'tabs' => self::TABS,
            'upcoming' => $upcoming,
            'previous' => $previous,
        ]);
    }

    /** Delete my account (asks for the password; refused while appointments are coming up). */
    public function destroy(Request $request, AccountDeletion $deletion): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', [
            'password' => ['bail', 'required', 'string', 'current_password'],
        ], [
            'password.required' => 'Enter your password to delete your account.',
            'password.current_password' => 'That password is not right.',
        ]);

        $user = $request->user();
        if ($reason = $deletion->blocker($user)) {
            return back()->withErrors(['password' => $reason], 'deleteAccount');
        }

        $deletion->delete($user);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Your account was deleted. Thank you for using Visions.');
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->except('current_password'));
        $oldEmail = $user->getOriginal('email');
        $emailChanged = $user->isDirty('email');

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            // Tell the old address, in case someone else made the change.
            Notification::route('mail', $oldEmail)->notify(new AccountSecurityNotice(AccountSecurityNotice::EMAIL_CHANGED, $user->email));
            \App\Support\SecurityLog::record('email_changed');
        }

        return redirect()->route('account', ['tab' => 'profile'])->with('status', 'Profile saved');
    }
}
