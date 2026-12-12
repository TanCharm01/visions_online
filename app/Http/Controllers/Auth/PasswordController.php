<?php

namespace App\Http\Controllers\Auth;

use App\Auth\UserSessions;
use App\Http\Controllers\Controller;
use App\Notifications\AccountSecurityNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request, UserSessions $sessions): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        $user = $request->user();
        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        // New session id for this browser; every other device is signed out.
        $request->session()->regenerate();
        $sessions->endOthers($user, $request->session()->getId());
        $user->notify(new AccountSecurityNotice(AccountSecurityNotice::PASSWORD_CHANGED));
        \App\Support\SecurityLog::record('password_changed');

        return back()->with('status', 'Password updated. Any other devices were signed out.');
    }
}
