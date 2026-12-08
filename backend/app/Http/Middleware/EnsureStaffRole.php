<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Usage: `staff` (any active staff member) or `staff:admin,superadmin`.
 * The role is read from the database on every request, not from the token.
 */
class EnsureStaffRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new AccessDeniedHttpException;
        }

        if (! $user->is_active) {
            $user->currentAccessToken()?->delete();
            throw new AuthenticationException;
        }

        if ($roles !== [] && ! in_array($user->role->value, $roles, true)) {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}
