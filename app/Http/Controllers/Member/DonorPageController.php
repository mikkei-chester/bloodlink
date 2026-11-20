<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Support\UserDonationHistory;

class DonorPageController extends Controller
{
    /**
     * A printable thank-you certificate for one of the signed-in member's own donations, with its place
     * among all their donations ("your 3rd donation"). Built from the same rows as the history page, so it
     * can only show a donation that is theirs; anything else is a 404.
     */
    public function certificate(string $kind, int $id)
    {
        $user = auth()->user();
        $history = UserDonationHistory::forUser($user)->sortBy('sort')->values();
        // "request" means a row in `donations`: REQ- for a blood request, DON- for one recorded at a facility.
        $number = str_pad((string) $id, 4, '0', STR_PAD_LEFT);
        $ids = $kind === 'drive' ? ['DRV-'.$number] : ['REQ-'.$number, 'DON-'.$number];
        $index = $history->search(fn ($row) => in_array($row['id'], $ids, true));

        abort_if($index === false, 404);

        return view('member.donation-certificate', [
            'user' => $user,
            'donation' => $history[$index],
            'number' => $index + 1,
            'total' => $history->count(),
        ]);
    }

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
