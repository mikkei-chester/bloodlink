<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Support\UserDonationHistory;

class DonorPageController extends Controller
{
    /**
     * The logged-in user's donation history.
     */
    public function history()
    {
        $user = auth()->user();
        $history = UserDonationHistory::forUser($user);

        return view('member.donation-history', [
            'donorProfile' => $user->donorProfile,
            'nextEligible' => UserDonationHistory::nextEligible($user->donorProfile),
            'byYear' => $history->groupBy('year')->map->sum('units')->sortKeysDesc(),
            'byKind' => $history->groupBy('kind')->map->count(),
            'history' => $history,
            'years' => $history->pluck('year')->unique()->sortDesc()->values(),
            'totalUnits' => $history->sum('units'),
        ]);
    }

    /**
     * The logged-in user's profile page.
     */
    public function profile()
    {
        $user = auth()->user();
        $donations = UserDonationHistory::forUser($user);

        return view('member.profile', [
            'user' => $user,
            'donorProfile' => $user->donorProfile,
            'nextEligible' => UserDonationHistory::nextEligible($user->donorProfile),
            'donations' => $donations,
            'totalUnits' => $donations->sum('units'),
        ]);
    }
}
