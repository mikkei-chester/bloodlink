<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Display the password reset view.
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Handle an incoming new password request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Here we will attempt to reset the user's password. If it is successful we
        // will update the password on an actual user model and persist it to the
        // database. Otherwise we will parse the error and return the response.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                // The link came to this inbox, so using it also confirms the address. This is how a
                // staff member's work email is confirmed: their invitation is a password reset link.
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                // Someone resetting because the account was taken over must not leave the other
                // person signed in: end every session the account has.
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();

                // Signed out, so record() would call it System; the person is known from the link.
                AuditLog::create([
                    'admin_id' => $user->id,
                    'by_system' => false,
                    'action' => 'Password Reset',
                    'description' => "{$user->email} reset their password with an emailed link. Every signed-in session was ended.",
                ]);

                event(new PasswordReset($user));
            }
        );

        // If the password was successfully reset, we will redirect the user back to
        // the application's home authenticated view. If there is an error we can
        // redirect them back to where they came from with their error message.
        // From a staff invitation (welcome=1, StaffInvitation) nothing was "reset": they chose their first password.
        $done = $request->boolean('welcome') ? 'Your password is set. You can sign in now.' : __($status);

        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', $done)
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
