<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\TransformsRequest;

/**
 * Removes NUL bytes and broken UTF-8 from everything a visitor sends. Postgres refuses
 * such text, so without this a tampered link or form would end in a server error.
 */
class ReadableText extends TransformsRequest
{
    public function handle($request, Closure $next)
    {
        abort_if(str_contains($request->decodedPath(), "\0"), 404);

        return parent::handle($request, $next);
    }

    protected function transform($key, $value)
    {
        return is_string($value) ? str_replace("\0", '', mb_scrub($value, 'UTF-8')) : $value;
    }
}
