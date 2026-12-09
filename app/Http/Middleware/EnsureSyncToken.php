<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the browser-extension sync API with a shared secret (SYNC_TOKEN).
 * With no token configured the API is switched off and answers 404.
 */
class EnsureSyncToken
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.sync.token');

        abort_if($expected === '', 404);

        abort_unless(hash_equals($expected, (string) $request->bearerToken()), 401, 'Invalid sync token.');

        return $next($request);
    }
}
