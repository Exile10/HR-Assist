<?php

use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\LogActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web:      __DIR__.'/../routes/web.php',
        api:      __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health:   '/healthz',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();

        $middleware->alias([
            'role' => EnsureRole::class,
            'perm' => EnsurePermission::class,
        ]);

        $middleware->api(append: [
            EnsureFrontendRequestsAreStateful::class,
            LogActivity::class,
        ]);

        $middleware->web(append: [
            LogActivity::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport([]);

        // Friendly per-status error views; for non-prod / API requests Laravel
        // still returns its default JSON / debug pages.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, $request) {
            if ($request->expectsJson()) return null;
            $code = $e->getStatusCode();
            $view = "errors.{$code}";
            return response()->view(view()->exists($view) ? $view : 'errors.500', [
                'exception' => $e,
                'message'   => $e->getMessage() ?: null,
            ], $code);
        });
    })
    ->create();
