<?php

namespace App\Notifications;

use App\Models\DriveDonation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Thanks a member after staff log their donation at a drive; it links to their donation history.
 *
 * Bell entry at once, email through the queue (AlsoSentByEmail).
 */
class DriveDonationRecorded extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DriveDonation $donation) {}

    public function toArray($notifiable): array
    {
        $drive = $this->donation->drive;

        return [
            'title' => 'Thank you! Your donation was recorded.',
            'subtitle' => "{$this->donation->units_donated} ".Str::plural('bag', $this->donation->units_donated)." of {$this->donation->blood_type}".($drive ? " · {$drive->title}" : ''),
            'drive_id' => $this->donation->drive_id,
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
