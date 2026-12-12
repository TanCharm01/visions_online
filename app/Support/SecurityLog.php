<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Writes one security event to storage/logs/security-YYYY-MM-DD.log as a JSON line:
 * the action, its outcome, when (UTC), who (user id and role), from where (IP) and
 * what (path), plus any extra details. Never pass passwords, tokens or card data.
 */
class SecurityLog
{
    public static function record(string $action, string $outcome = 'success', array $details = []): void
    {
        $request = request();
        $user = Auth::user();

        Log::channel('security')->info($action, [
            'outcome' => $outcome,
            'at_utc' => now('UTC')->format('Y-m-d\TH:i:s\Z'),
            'user_id' => $user?->id,
            'role' => $user?->role?->value,
            'ip' => $request?->ip(),
            'method' => $request?->method(),
            'path' => $request ? '/'.ltrim($request->path(), '/') : null,
            ...$details,
        ]);
    }
}
