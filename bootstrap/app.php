<?php

use App\Http\Middleware\EnsureAccountNotSuspended;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureMemberAccount;
use App\Http\Middleware\EnsureOrganizationApproved;
use App\Http\Middleware\RefuseSignUpWhileSignedIn;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'org.approved' => EnsureOrganizationApproved::class,
            'member' => EnsureMemberAccount::class,
            'admin' => EnsureAdmin::class,
            'signup.guest' => RefuseSignUpWhileSignedIn::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
            // Signs a session out when its account's password was changed elsewhere (logoutOtherDevices).
            AuthenticateSession::class,
            // A suspended member is signed out on their next request (suspending also deletes their sessions).
            EnsureAccountNotSuspended::class,
            // A ceiling on requests per account or IP (AppServiceProvider::configureRateLimits).
            // After SecurityHeaders, so a 429 page still carries the headers.
            ThrottleRequests::class.':global',
        ]);

        // Laravel sorts known middleware (sessions, auth, throttles) by a priority list; without
        // this, every throttle would run outside SecurityHeaders and its 429 page would go out bare.
        $middleware->prependToPriorityList(
            before: ThrottleRequests::class,
            prepend: SecurityHeaders::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Two identical submissions can pass validation together; the database's unique keys
        // then refuse the second. Answer that with a message, not an error page.
        $exceptions->render(function (UniqueConstraintViolationException $e, Request $request) {
            return $request->expectsJson()
                ? response()->json(['message' => 'That was already recorded.'], 409)
                : back()->withInput()->with('error', 'That was already recorded. Nothing was saved twice.');
        });
    })->create();
