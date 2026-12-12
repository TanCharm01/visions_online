<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Links only ever carry plain values (?tab=profile, ?date=2026-12-03). A tampered link
 * like ?tab[]=x would otherwise reach code that expects text. Lists are dropped from
 * the query string, except the few parameters that are lists by design.
 */
class ScalarQueryString
{
    /** Query parameters that are lists on purpose (add-ons picked on the booking page). */
    private const LISTS = ['addons'];

    public function handle(Request $request, Closure $next): Response
    {
        $query = $request->query->all();
        $clean = [];
        foreach ($query as $key => $value) {
            if (! is_array($value)) {
                $clean[$key] = $value;
            } elseif (in_array($key, self::LISTS, true)) {
                $clean[$key] = array_values(array_filter($value, 'is_scalar'));
            }
        }

        if ($clean !== $query) {
            $request->query->replace($clean);
        }

        return $next($request);
    }
}
