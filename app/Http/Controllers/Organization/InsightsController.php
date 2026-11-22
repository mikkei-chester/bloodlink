<?php

namespace App\Http\Controllers\Organization;

use App\Support\Insights;
use Illuminate\Http\Request;

/**
 * What the organization's own records say about its requests, drive sign-ups, stock and (for the owner
 * and managers) team sign-ins. Own organization only: every query is scoped to it inside Insights.
 */
class InsightsController extends OrganizationController
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $org = $user->organization;
        $days = Insights::period($request->input('days'));
        $insights = new Insights($org, $days);
        $manager = $user->canManageOrganization();

        return view('organization.insights', [
            'org' => $org,
            'days' => $days,
            'requests' => $insights->requests(),
            'drives' => $insights->driveSignups(),
            'stock' => $insights->stock(),
            'activity' => $insights->activity(),
            // Sign-ins are the team's, so only the owner and managers see them.
            'signIns' => $manager ? $insights->signIns() : null,
            'signInsUrl' => $manager ? route('organization.sign-ins.index') : null,
            'auditUrl' => route('organization.audit.index'),
            'baseUrl' => route('organization.insights.index'),
        ]);
    }
}
