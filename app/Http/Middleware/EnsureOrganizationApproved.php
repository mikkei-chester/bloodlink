<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOrganizationApproved
{
    public function handle(Request $request, Closure $next)
    {
        $org = auth()->user()->organization;

        if ($org && $org->verification_status !== 'approved' && $request->isMethod('GET')) {
            return redirect()->route('organizations.show', $org);
        }

        abort_unless($org && $org->verification_status === 'approved', 403);

        return $next($request);
    }
}
