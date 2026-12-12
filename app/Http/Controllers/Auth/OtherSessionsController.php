<?php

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
