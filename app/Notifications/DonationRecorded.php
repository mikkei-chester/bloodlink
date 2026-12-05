<?php

namespace App\Notifications;

use App\Models\Donation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells a member that an organization recorded the blood they gave at its facility (Record intake),
 * as DriveDonationRecorded does for a drive. Request donations have their own notice (DonorResponseUpdated).
 */
class DonationRecorded extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected Donation $donation) {}

    public function toArray($notifiable): array
    {
        $org = $this->donation->takenBy();

        return [
            'title' => 'Thank you! Your donation was recorded.',
            'subtitle' => "{$this->donation->units} ".Str::plural('bag', $this->donation->units)." of {$this->donation->blood_type}".($org ? " · {$org->org_name}" : ''),
            'donation_id' => $this->donation->id,
            'icon' => 'check',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.donation-history');
    }

    protected function mailAction(): string
    {
        return 'See your donations';
    }
}
