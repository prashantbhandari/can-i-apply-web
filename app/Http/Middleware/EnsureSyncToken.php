<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates the browser-extension sync API with a user's personal token,
 * generated on the Settings page.
 */
class EnsureSyncToken
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->bearerToken();
        $user = $token === '' ? null : User::query()->where('sync_token', hash('sha256', $token))->first();

        abort_if($user === null, 401, 'Invalid sync token.');

        Auth::setUser($user);

        return $next($request);
    }
}
