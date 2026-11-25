<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Guards the organization portal (route alias "org.approved"): only staff of an
 * approved organization get through.
 *
 * A pending, rejected or suspended organization's team is sent to its application
 * page when they open a page, and any write (POST, PATCH, DELETE) is refused with 403,
 * so nothing can change while the organization is not approved.
 */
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
