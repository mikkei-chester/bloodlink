<?php

namespace App\Http\Controllers\Organization;

use App\Models\LoginEvent;
use App\Support\LoginHistory;
use Illuminate\Http\Request;

/**
 * The organization's team sign-ins, for the owner and managers only. It lists the people who work for
 * this organization (owner and staff, removed staff included in the log) and nobody else.
 */
class SignInController extends OrganizationController
{
    public function index(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->canManageOrganization(), 403);

        $org = $user->organization;
        $teamIds = $org->teamUserIds();

        $events = LoginEvent::with('user')
            ->whereIn('user_id', $teamIds)
            ->latest('created_at')
            ->latest('id')
            ->paginate(25);

        // The people on the team now and when each last signed in successfully.
        $team = $org->teamUsers();
        $lastByUser = LoginEvent::whereIn('user_id', $team->pluck('id'))
            ->where('result', LoginEvent::SUCCESS)
            ->selectRaw('user_id, max(created_at) as last_at')
            ->groupBy('user_id')
            ->pluck('last_at', 'user_id');
        $failedByUser = LoginEvent::whereIn('user_id', $team->pluck('id'))
            ->whereIn('result', [LoginEvent::FAILED, LoginEvent::LOCKED])
            ->where('created_at', '>=', now()->subDays(30))
            ->selectRaw('user_id, count(*) as n')
            ->groupBy('user_id')
            ->pluck('n', 'user_id');

        return view('organization.sign-ins', [
            'org' => $org,
            'events' => $events,
            'summary' => LoginHistory::summary($teamIds),
            'team' => $team,
            'lastByUser' => $lastByUser,
            'failedByUser' => $failedByUser,
            'retention' => (int) config('security.login_history_days'),
        ]);
    }
}
