<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\SystemHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // A mail server failure is logged, not shown: only registered addresses are sent anything,
        // so an error page would tell a stranger which emails have an account.
        try {
            Password::sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            SystemHealth::markMailFailed($e);
        }

        // The same answer whether or not the address has an account (or was asked too recently),
        // so this form cannot be used to find out which emails are registered.
        return back()->with('status', 'If an account exists for that email address, a password reset link has been sent to it.');
    }
}
