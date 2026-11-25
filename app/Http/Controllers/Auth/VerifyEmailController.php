<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the signed-in user's email address as confirmed (the link in VerifyEmailNotification) and
     * open their own portal with a note.
     *
     * The checks Laravel's `signed` middleware and EmailVerificationRequest make are done here instead,
     * so a link that has run out, or was opened while signed in to another account, explains itself
     * and offers the way forward rather than showing a bare 403 page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $home = redirect()->to($user->homeUrl());

        $forThisAccount = hash_equals((string) $user->getKey(), (string) $request->route('id'))
            && hash_equals(sha1($user->getEmailForVerification()), (string) $request->route('hash'));

        if (! $forThisAccount) {
            // Never say which account the link was for.
            return $home->with('portal_notice', 'That confirmation link belongs to a different BloodLink account. Sign out, then open the link again and sign in with the account it was sent to.');
        }

        if ($user->hasVerifiedEmail()) {
            return $home->with('portal_notice', 'Your email address is already confirmed.');
        }

        if (! $request->hasValidSignature()) {
            return $home->with('portal_notice', 'That confirmation link has run out or is not complete. Use "Send a new link" below and open the newest email.');
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
            AuditLog::record('Email Confirmed', "{$user->name} confirmed their email address.");
        }

        return $home->with('portal_notice', 'Your email address is confirmed. Thank you.');
    }
}
