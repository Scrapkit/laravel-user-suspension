<?php

namespace Scrapkit\UserSuspension\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && method_exists($user, 'isSuspended') && $user->isSuspended()) {
            abort(
                config('user-suspension.middleware.status', 403),
                config('user-suspension.middleware.message', 'Your account has been suspended.'),
            );
        }

        return $next($request);
    }
}
