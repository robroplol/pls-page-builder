<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify registers the password reset POST routes without a rate limit.
 * Allow 5 requests per minute per IP across both of them.
 */
class ThrottlePasswordResets
{
    public const MAX_ATTEMPTS = 5;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('password.email', 'password.update')) {
            return $next($request);
        }

        $key = 'password-reset|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw new ThrottleRequestsException('Too many password reset attempts. Please try again in a minute.', null, [
                'Retry-After' => RateLimiter::availableIn($key),
            ]);
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
