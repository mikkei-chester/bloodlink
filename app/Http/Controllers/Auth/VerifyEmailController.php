<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the signed-in user's email address as confirmed (the link in VerifyEmailNotification) and
     * open their own portal with a note.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
            AuditLog::record('Email Confirmed', "{$user->name} confirmed their email address.");
        }

        return redirect()->to($user->homeUrl())->with('portal_notice', 'Your email address is confirmed. Thank you.');
    }
}
