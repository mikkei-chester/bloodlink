<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Where the installed app opens (the web app manifest's start_url). One home-screen icon serves
 * every account type, so this sends each person to their own portal, the same way signing in does.
 */
class StartController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->isOrganizationAccount()) {
            // org.approved sends an organization that is not approved yet to its application page.
            return redirect()->route('organization.dashboard');
        }

        return redirect()->route('dashboard');
    }
}
