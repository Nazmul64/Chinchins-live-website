<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'games/*',
            'games-api/*',
            'play/*',
            'kyc/*',
            'profile/*',
            'wallet/*',
            'call/*',
            'auth/*',
            'coin-packages/*',
            'deposit/*',
        ]);

        $middleware->append(\App\Http\Middleware\BumpLiveSyncVersion::class);

        $middleware->alias([
            'permission'   => \App\Http\Middleware\CheckPermissionMiddleware::class,
            'role'         => \App\Http\Middleware\CheckRoleMiddleware::class,
            'admin.status' => \App\Http\Middleware\CheckAdminStatusMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request, \Throwable $e) {
            if ($request->is('admin/*') && !$request->expectsJson() && !$request->wantsJson()) {
                return false;
            }
            return true;
        });
    })->create();
