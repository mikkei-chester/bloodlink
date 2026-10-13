<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The donor and requester pages are for member accounts only. An account is exactly one of
 * admin, organization account or member, so admins and organization accounts are sent to
 * their own portal.
 */
class EnsureMemberAccount
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($organization = $user->organization) {
            return $organization->verification_status === 'approved'
                ? redirect()->route('organization.dashboard')
                : redirect()->route('organizations.show', $organization);
        }

        return $next($request);
    }
}
