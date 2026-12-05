<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The sign-up pages (member and organization) are for people who are signed out. A browser
 * that is already signed in, for example with a sign-up form left open in another tab, is
 * told so and sent to its own home page. Laravel's plain `guest` middleware sent it there
 * without a word, so the person believed the new account was made and found themselves in
 * their other account. The step-1 email check gets a 409 the form can explain.
 */
class RefuseSignUpWhileSignedIn
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $message = "You are signed in as {$user->email}, so no new account was made. To create a different account, sign out first.";

        if ($request->expectsJson()) {
            return response()->json(['signed_in' => true, 'message' => $message], 409);
        }

        return redirect()->to($user->homeUrl())->with('portal_notice', $message);
    }
}
