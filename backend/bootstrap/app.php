<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Consistent JSON envelope for every API error:
        // { "success": false, "message": "...", "errors": {...}? }
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return match (true) {
                $e instanceof ValidationException => response()->json([
                    'success' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422),

                $e instanceof TokenExpiredException => response()->json([
                    'success' => false,
                    'message' => 'Token has expired.',
                ], 401),

                $e instanceof AuthenticationException,
                $e instanceof JWTException => response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401),

                $e instanceof AuthorizationException,
                $e instanceof AccessDeniedHttpException => response()->json([
                    'success' => false,
                    'message' => 'This action is unauthorized.',
                ], 403),

                // The auth middleware redirects guests to a named "login" route that
                // an API-only app does not define; for api/* requests treat that as
                // a plain 401 instead of leaking a 500.
                $e instanceof RouteNotFoundException && $request->is('api/*') => response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401),

                $e instanceof NotFoundHttpException,
                $e instanceof ModelNotFoundException => response()->json([
                    'success' => false,
                    'message' => 'Resource not found.',
                ], 404),

                $e instanceof QueryException
                    && str_contains(strtolower($e->getMessage()), 'foreign key constraint') => response()->json([
                    'success' => false,
                    'message' => 'This record is still referenced by other records.',
                ], 409),

                default => response()->json([
                    'success' => false,
                    'message' => config('app.debug') ? $e->getMessage() : 'Server error.',
                ], 500),
            };
        });
    })->create();
