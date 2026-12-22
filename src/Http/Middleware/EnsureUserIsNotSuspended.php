<?php

namespace Scrapkit\UserSuspension\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use LogicException;
use Scrapkit\UserSuspension\Concerns\Suspendable;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotSuspended
{
    /**
     * @throws LogicException when the user cannot be suspended, because letting
     *                        them through would leave the route unprotected
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! method_exists($user, 'isSuspended')) {
            throw new LogicException(sprintf(
                'The not-suspended middleware requires [%s] to use the [%s] trait.',
                $user::class,
                Suspendable::class,
            ));
        }

        if ($user?->isSuspended()) {
            abort(
                config('user-suspension.middleware.status', 403),
                config('user-suspension.middleware.message', 'Your account has been suspended.'),
            );
        }

        return $next($request);
    }
}
