<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    /**
     * Every /admin route is for administrators only. Each admin action also checks this
     * itself; the middleware means a new action cannot be left open by forgetting to.
     *
     * Anyone signed in who is not an administrator gets "not found", not "forbidden" (decided
     * 2026-11-22): the public site no longer links to the admin side, so its addresses should not
     * confirm they exist either. Guests are still sent to sign in by the `auth` middleware that runs
     * first, as on every other portal, so an administrator whose session expired lands on the login page.
     */
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'admin', 404);

        return $next($request);
    }
}
