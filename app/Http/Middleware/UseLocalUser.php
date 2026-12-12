<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * With AUTH_ENABLED=false, signs every web request in as the local user so
 * that no login is needed. Does nothing when authentication is on.
 */
class UseLocalUser
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.enabled')) {
            // A hash left over from another account would make auth.session sign us out.
            $request->session()->forget('password_hash_'.Auth::getDefaultDriver());

            Auth::setUser(User::local());
        }

        return $next($request);
    }
}
