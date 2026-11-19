<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();
        $user = $request->user();

        // Staff whose organization removed them keep their account (so the audit log keeps their name)
        // but can no longer sign in anywhere.
        if ($user->isRemovedStaff()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'This staff account was removed by its organization. Ask a manager there if you still need access.',
            ]);
        }

        if ($request->portal === 'organization') {
            $organization = $user->organization;

            if (! $organization) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => 'This account is not linked to an organization.',
                ]);
            }

            if ($organization->verification_status !== 'approved') {
                return redirect()->route('organizations.show', $organization);
            }

            return redirect()->route('organization.dashboard');
        }

        if ($request->portal === 'admin') {
            if ($user->role !== 'admin') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                throw ValidationException::withMessages([
                    'email' => 'This account does not have administrator access.',
                ]);
            }

            return redirect()->route('admin.dashboard');
        }

        // The donor and requester side is for member accounts only.
        if (! $user->isMember()) {
            $tab = $user->isAdmin() ? 'Admin' : 'Organization';

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => "This is an {$tab} account. Please sign in on the {$tab} tab.",
            ]);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // A shared phone keeps nothing of the last person: the browser drops its saved copies of
        // BloodLink's pages (HTTP and back/forward cache). Not "storage": the service worker holds
        // only public files, and harmless preferences such as open dashboard folds stay.
        return redirect('/')->header('Clear-Site-Data', '"cache"');
    }
}
