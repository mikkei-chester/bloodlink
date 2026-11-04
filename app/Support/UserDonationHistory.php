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
     * Every donation recorded for a user, newest first: attended drive donations
     * and donations made for a blood request.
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

        foreach ($user->donations()->with('bloodRequest.organization')->get() as $donation) {
            $org = $donation->bloodRequest?->organization;

            $rows->push([
                'id' => 'REQ-' . str_pad((string) $donation->id, 4, '0', STR_PAD_LEFT),
                'certificate' => route('ui.donation-certificate', ['kind' => 'request', 'id' => $donation->id]),
                'drive' => 'Donation for a blood request',
                'kind' => 'Blood request',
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
