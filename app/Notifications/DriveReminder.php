<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DriveReminder extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DonationDrive $drive) {}

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Reminder: your donation drive is tomorrow.',
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')} · {$this->drive->timeRange()}",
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
        return 'See the drive';
    }
}
