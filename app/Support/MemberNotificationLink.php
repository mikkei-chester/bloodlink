<?php

namespace App\Support;

use App\Notifications\BloodRequestStatusUpdated;
use App\Notifications\DonorResponseUpdated;
use App\Notifications\DonorsNeeded;
use App\Notifications\DonorVerificationUpdated;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Where a member's notification leads: the page about the thing it concerns,
 * or the Activity Log when there is no better place.
 */
class MemberNotificationLink
{
    public static function for(DatabaseNotification $notification): string
    {
        $data = $notification->data;

        return match (true) {
            in_array($notification->type, [BloodRequestStatusUpdated::class, \App\Notifications\RequestClosingSoon::class], true) => route('ui.my-requests'),
            in_array($notification->type, [DonorsNeeded::class, DonorResponseUpdated::class], true) && isset($data['request_id']) => route('requests.index'),
            isset($data['drive_id']) => route('ui.donationDriveDetails', $data['drive_id']),
            $notification->type === DonorVerificationUpdated::class => route('ui.profile'),
            $notification->type === \App\Notifications\DonorEligibleAgain::class => route('ui.findDonationDrive'),
            $notification->type === \App\Notifications\DonationRecorded::class => route('ui.donation-history'),
            default => route('ui.activity-log'),
        };
    }
}
