<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // UI language (English / Indonesian) for the web pages only; the API always answers in English.
        $middleware->web(append: [SetLocale::class]);

        // API requests never get redirected to the login page.
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api/*') ? null : route('login')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* response (and every request that asks for JSON) is rendered as JSON.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );

        // Consistent, non-leaking error format for the API: {"message": "...", "errors": {...}}
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // 422 and 401 already use the standard JSON format.
            if ($e instanceof ValidationException || $e instanceof AuthenticationException) {
                return null;
            }

            if ($e instanceof NotFoundHttpException) {
                return response()->json(['message' => 'Resource not found.'], 404);
            }

            if ($e instanceof AccessDeniedHttpException) {
                return response()->json(['message' => 'This action is unauthorized.'], 403);
            }

            if ($e instanceof HttpExceptionInterface) {
                return response()->json(
                    ['message' => $e->getMessage() ?: 'Request could not be processed.'],
                    $e->getStatusCode()
                );
            }

            // Never expose stack traces or internal messages.
            return response()->json(['message' => 'Server error.'], 500);
        });
    })
    ->create();
