<?php

namespace App\Http\Controllers;

use App\Support\UserDonationHistory;

class DonorPageController extends Controller
{
    /**
     * The logged-in user's donation history.
     */
    public function history()
    {
        $history = UserDonationHistory::forUser(auth()->user());

        return view('ui.donation-history', [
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

        return view('ui.profile', [
            'user' => $user,
            'donorProfile' => $user->donorProfile,
            'donations' => $donations,
            'totalUnits' => $donations->sum('units'),
        ]);
    }
}
