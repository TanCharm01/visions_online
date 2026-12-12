<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records every change made in the admin and stylist areas (anything that isn't a
 * GET): who did what, to which record, and whether it worked. Covers approvals,
 * commission and price changes, booking status changes and payouts.
 */
class AuditChanges
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe()) {
            $route = $request->route();
            $target = collect($route?->parameters() ?? [])
                ->map(fn ($p) => is_object($p) && method_exists($p, 'getRouteKey') ? class_basename($p).':'.$p->getRouteKey() : (is_scalar($p) ? $p : null))
                ->filter()->values()->all();
            $failed = $response->getStatusCode() >= 400 || $request->session()->has('errors');

            SecurityLog::record($route?->getName() ?? 'unnamed', $failed ? 'failure' : 'success', [
                'target' => $target,
                'status' => $response->getStatusCode(),
                // Field names only, never values: they can hold personal data.
                'fields' => array_values(array_diff(array_keys($request->except(['_token', '_method'])), ['password', 'password_confirmation', 'current_password'])),
            ]);
        }

        return $response;
    }
}
