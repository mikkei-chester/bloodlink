<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Support\UserActivityFeed;

class ActivityLogController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $activities = UserActivityFeed::forUser($user)->map(fn ($entry) => $entry + [
            'when' => $entry['at']->toDisplay()->format('M d, Y · g:i A'),
        ]);

        // Opening the log counts as having seen the notifications, so the dashboard bell clears.
        $user->unreadNotifications()->update(['read_at' => now()]);

        $typeLabels = ['all' => 'All', 'account' => 'Account', 'request' => 'Requests', 'donation' => 'Donations'];
        $counts = $activities->countBy('type');

        return view('member.activity', compact('activities', 'typeLabels', 'counts'));
    }
}
