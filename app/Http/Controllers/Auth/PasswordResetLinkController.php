<?php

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
