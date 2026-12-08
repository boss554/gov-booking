<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureStaffRole;
use App\Http\Middleware\EnsureVisitor;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(append: [SetSecurityHeaders::class]);
        $middleware->throttleApi();
        $middleware->alias([
            'visitor' => EnsureVisitor::class,
            'staff' => EnsureStaffRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every error from the API uses one shape: { message, code, errors? }.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $json = fn (string $message, string $code, int $status, array $extra = [], array $headers = []) => response()->json(
            ['message' => $message, 'code' => $code] + $extra,
            $status,
            $headers,
        );

        $exceptions->render(fn (ApiException $e) => $json($e->getMessage(), $e->errorCode, $e->status, $e->extra));

        $exceptions->render(fn (ValidationException $e) => $json(
            $e->getMessage(), 'VALIDATION_FAILED', 422, ['errors' => $e->errors()],
        ));

        $exceptions->render(fn (AuthenticationException $e) => $json('Please sign in again.', 'UNAUTHENTICATED', 401));

        $exceptions->render(fn (AuthorizationException|AccessDeniedHttpException $e) => $json(
            'You do not have access to this.', 'FORBIDDEN', 403,
        ));

        $exceptions->render(fn (NotFoundHttpException $e) => $json('Not found.', 'NOT_FOUND', 404));

        $exceptions->render(fn (MethodNotAllowedHttpException $e) => $json('Method not allowed.', 'METHOD_NOT_ALLOWED', 405));

        $exceptions->render(fn (ThrottleRequestsException $e) => $json(
            'Too many attempts. Please wait a moment.', 'TOO_MANY_REQUESTS', 429, [], $e->getHeaders(),
        ));

        // Anything unexpected: never leak details unless debugging locally.
        $exceptions->render(function (Throwable $e, Request $request) use ($json) {
            if (! $request->is('api/*') || $e instanceof HttpExceptionInterface || config('app.debug')) {
                return null;
            }

            return $json('Something went wrong. Please try again.', 'SERVER_ERROR', 500);
        });
    })->create();
