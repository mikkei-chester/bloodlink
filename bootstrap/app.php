<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'org.approved' => \App\Http\Middleware\EnsureOrganizationApproved::class,
            'member' => \App\Http\Middleware\EnsureMemberAccount::class,
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            // Signs a session out when its account's password was changed elsewhere (logoutOtherDevices).
            \Illuminate\Session\Middleware\AuthenticateSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Two identical submissions can pass validation together; the database's unique keys
        // then refuse the second. Answer that with a message, not an error page.
        $exceptions->render(function (\Illuminate\Database\UniqueConstraintViolationException $e, Request $request) {
            return $request->expectsJson()
                ? response()->json(['message' => 'That was already recorded.'], 409)
                : back()->withInput()->with('error', 'That was already recorded. Nothing was saved twice.');
        });
    })->create();
