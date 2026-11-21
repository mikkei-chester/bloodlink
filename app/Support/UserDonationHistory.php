<?php

namespace App\Support;

use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class UserDonationHistory
{
    /**
     * When a donor may give again: config('blood.donation_interval_months') months (3) after their last recorded donation.
     * Returns null when there is no donation on record, otherwise
     * ['date' => 'Dec 6, 2026', 'ready' => bool, 'days' => days still to wait].
     */
    public static function nextEligible(?DonorProfile $profile): ?array
    {
        if (! $profile || ! $profile->last_donation_date) {
            return null;
        }

        $next = Carbon::parse($profile->last_donation_date)->addMonths((int) config('blood.donation_interval_months'))->startOfDay();
        $days = (int) floor(now()->localDate()->diffInDays($next, false));

        return [
            'date' => $next->format('M j, Y'),
            'ready' => $days <= 0,
            'days' => max(0, $days),
        ];
    }

    /**
     * Every donation recorded for a user, newest first: attended drive donations, donations
     * made for a blood request, and donations recorded at a facility through Record intake.
     */
    public static function forUser(User $user): Collection
    {
        $rows = collect();

        $driveDonations = DriveDonation::with('drive.organization')
            ->where('donor_id', $user->id)
            ->where('attended', true)
            ->get();

        foreach ($driveDonations as $donation) {
            $drive = $donation->drive;
            $org = $drive?->organization;
            $date = $drive?->date ?? $donation->created_at;

            $rows->push([
                'id' => 'DRV-' . str_pad((string) $donation->id, 4, '0', STR_PAD_LEFT),
                'certificate' => route('ui.donation-certificate', ['kind' => 'drive', 'id' => $donation->id]),
                'drive' => $drive->title ?? 'Donation drive',
                'kind' => 'Donation drive',
                'org' => $org->org_name ?? 'Unknown organization',
                'city' => $drive->city ?? ($org->city ?? '—'),
                'address' => $org?->facility_address ?: ($drive->city ?? '—'),
                'phone' => $org->phone ?? '—',
                'date' => $date->format('M j, Y'),
                'year' => $date->format('Y'),
                'type' => $donation->blood_type,
                'units' => (int) $donation->units_donated,
                'sort' => $date->timestamp,
            ]);
        }

        // Rows in `donations`: given for a blood request, or given at an organization's facility and
        // recorded through Record intake (no request; the organization is on the row itself).
        foreach ($user->donations()->with('organization', 'bloodRequest.organization')->get() as $donation) {
            $org = $donation->takenBy();
            $forRequest = $donation->blood_request_id !== null;
            $number = str_pad((string) $donation->id, 4, '0', STR_PAD_LEFT);

            $rows->push([
                'id' => ($forRequest ? 'REQ-' : 'DON-') . $number,
                'certificate' => route('ui.donation-certificate', ['kind' => 'request', 'id' => $donation->id]),
                'drive' => $forRequest ? 'Donation for a blood request' : 'Donation at ' . ($org->org_name ?? 'a blood bank'),
                'kind' => $forRequest ? 'Blood request' : 'At a facility',
                'org' => $org->org_name ?? 'Unknown organization',
                'city' => $org->city ?? '—',
                'address' => $donation->location,
                'phone' => $org->phone ?? '—',
                'date' => $donation->donation_date->format('M j, Y'),
                'year' => $donation->donation_date->format('Y'),
                'type' => $donation->blood_type ?? '—',
                'units' => (int) ($donation->units ?? 1),
                'sort' => $donation->donation_date->timestamp,
            ]);
        }

        return $rows->sortByDesc('sort')->values();
    }
}
