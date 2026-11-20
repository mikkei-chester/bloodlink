<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a donor in the drive's city that a new donation drive was posted (App\Support\DonorAlerts::forDrive).
 * Sent once per drive, to members who did not turn drive announcements off in Account Settings.
 */
class NewDriveNearby extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DonationDrive $drive) {}

    public function toArray($notifiable): array
    {
        $org = $this->drive->organization?->org_name ?? 'A blood bank';

        return [
            'title' => "{$org} is holding a donation drive in {$this->drive->city}.",
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')} · {$this->drive->timeRange()}. Sign up so we can remind you.",
            'drive_id' => $this->drive->id,
            'icon' => 'calendar',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.donationDriveDetails', $this->drive);
    }

    protected function mailAction(): string
    {
        return 'See the drive and sign up';
    }
}
