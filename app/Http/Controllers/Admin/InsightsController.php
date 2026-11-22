<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Insights;
use Illuminate\Http\Request;

/**
 * The same insights as an organization sees, across the whole platform, plus every organization side by side.
 */
class InsightsController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $days = Insights::period($request->input('days'));
        $insights = new Insights(null, $days);

        return view('admin.insights', [
            'days' => $days,
            'requests' => $insights->requests(),
            'drives' => $insights->driveSignups(),
            'stock' => $insights->stock(),
            'activity' => $insights->activity(),
            'signIns' => $insights->signIns(),
            'orgs' => $insights->organizations(),
            'signInsUrl' => route('admin.sign-ins.index'),
            'auditUrl' => route('admin.audit.index'),
            'baseUrl' => route('admin.insights.index'),
        ]);
    }
}
