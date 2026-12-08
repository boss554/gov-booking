<?php

namespace App\Http\Middleware;

use App\Models\Visitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Only visitor tokens may use visitor routes. */
class EnsureVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof Visitor) {
            throw new AccessDeniedHttpException;
        }

        return $next($request);
    }
}
