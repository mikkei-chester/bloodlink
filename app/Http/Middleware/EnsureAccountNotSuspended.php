<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A member an administrator suspended is signed out on their next request, whatever session or
 * "Remember me" cookie they hold. Suspending already deletes their sessions; this is the net under
 * that, and it costs nothing for a guest (no user is loaded) or a normal account (one null check).
 */
class EnsureAccountNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuspended()) {
            $reason = $user->suspension_reason;

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'This account is suspended.'.($reason ? ' Reason: '.rtrim($reason, '. ').'.' : '').' If you think this is a mistake, contact a BloodLink administrator.',
            ]);
        }

        return $next($request);
    }
}
