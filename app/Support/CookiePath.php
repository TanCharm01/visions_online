<?php

namespace App\Support;

/**
 * The cookie path for the app's own folder: "/~user/visions" for
 * http://host/~user/visions, "/" for an app at the root of its domain. On a shared
 * host this keeps the browser from sending Visions' cookies to other people's sites.
 */
final class CookiePath
{
    public static function for(?string $explicit, ?string $appUrl): string
    {
        if (filled($explicit)) {
            return $explicit;
        }

        return rtrim((string) parse_url((string) $appUrl, PHP_URL_PATH), '/') ?: '/';
    }
}
