<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LoginEvent;
use App\Support\LoginHistory;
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
            LoginHistory::record($request, LoginEvent::REMOVED_STAFF, $user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'This staff account was removed by its organization. Ask a manager there if you still need access.',
            ]);
        }

        // A member an administrator suspended is refused the same way (organizations are suspended as a
        // whole and are met by the notice on their application page instead).
        if ($user->isSuspended()) {
            LoginHistory::record($request, LoginEvent::SUSPENDED, $user);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'This account is suspended.'.($user->suspension_reason ? ' Reason: '.rtrim($user->suspension_reason, '. ').'.' : '').' If you think this is a mistake, contact a BloodLink administrator.',
            ]);
        }

        // The account decides the portal; the tab only changes the form's wording. The password was
        // right, so someone on the wrong tab is signed in to their own portal with a note, not refused.
        $portal = $user->isAdmin() ? 'admin' : ($user->isOrganizationAccount() ? 'organization' : 'donor');
        $home = $user->homeUrl();

        LoginHistory::record($request, LoginEvent::SUCCESS, $user, $portal);

        // A page asked for before signing in (a check-in QR code, a link in an email) is opened
        // after sign-in, unless it belongs to a portal this account cannot use.
        $intended = $request->session()->pull('url.intended');
        $fits = $intended && in_array($this->portalOf($intended), [null, $portal], true);
        $destination = $fits ? $intended : $home;

        $redirect = redirect()->to($destination);

        if ($request->filled('portal') && $request->portal !== $portal) {
            $name = ['admin' => 'administrator', 'organization' => 'organization', 'donor' => 'donor and requester'][$portal];
            $redirect->with('portal_notice', "This is an {$name} account, so you are signed in to the {$name} side of BloodLink.");
        }

        return $redirect;
    }

    /**
     * Which portal a URL belongs to: 'admin', 'organization', or null for pages any account may open
     * (member pages send other accounts to their own portal themselves).
     */
    private function portalOf(string $url): ?string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        $base = trim((string) parse_url(url('/'), PHP_URL_PATH), '/');

        if ($base !== '' && str_starts_with($path, $base.'/')) {
            $path = substr($path, strlen($base) + 1);
        }

        foreach (['admin', 'organization'] as $portal) {
            if ($path === $portal || str_starts_with($path, $portal.'/')) {
                return $portal;
            }
        }

        return null;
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
        // Inside the installed app (partials.pwa-head adds `app=1` to the logout form) the person lands
        // on the welcome screen; on the website, on the home page.
        return redirect($request->boolean('app') ? route('start') : '/')->header('Clear-Site-Data', '"cache"');
    }
}
