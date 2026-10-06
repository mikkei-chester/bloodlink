<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOrganizationApproved
{
    public function handle(Request $request, Closure $next)
    {
        $org = auth()->user()->organization;

        abort_unless($org && $org->verification_status === 'approved', 403);

        return $next($request);
    }
}