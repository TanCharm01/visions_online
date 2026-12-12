<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admins are signed out after a shorter idle time than everyone else
 * (config visions.security.admin_idle_minutes), so an admin session left open on a
 * shared computer can't be picked up later. Checked on the server, per request.
 */
class AdminIdleTimeout
{
    public const KEY = 'admin_last_activity';

    public function handle(Request $request, Closure $next): Response
    {
        $limit = (int) config('visions.security.admin_idle_minutes', 30) * 60;
        $last = (int) $request->session()->get(self::KEY, 0);

        if ($last > 0 && time() - $last > $limit) {
            \App\Support\SecurityLog::record('admin_idle_timeout', 'success');
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->guest(route('login'))
                ->with('status', 'You were signed out after '.intdiv($limit, 60).' minutes without activity. Please log in again.');
        }

        $request->session()->put(self::KEY, time());

        return $next($request);
    }
}
