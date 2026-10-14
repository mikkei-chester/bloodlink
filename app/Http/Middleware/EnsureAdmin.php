<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdmin
{
    /**
     * Every /admin route is for administrators only. Each admin action also checks this
     * itself; the middleware means a new action cannot be left open by forgetting to.
     */
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'admin', 403);

        return $next($request);
    }
}
