<?php

namespace App\Notifications;

use App\Models\DonorProfile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Sent once when a donor's waiting time after their last donation is over (bloodlink:eligibility-reminders),
 * so repeat donors know they can give again.
 */
class DonorEligibleAgain extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DonorProfile $donor) {}

    public function toArray($notifiable): array
    {
        return [
            'title' => 'You can donate blood again.',
            'subtitle' => 'Your last donation was on '.$this->donor->last_donation_date->format('M j, Y')
                .'. Find a drive near you, or offer to help a request for your type ('.$this->donor->blood_type.').',
            'donor_id' => $this->donor->id,
            'event' => 'eligible_again',
            'icon' => 'heart',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.findDonationDrive');
    }

    protected function mailAction(): string
    {
        return 'Find a drive';
    }
}
