<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Notifications\Notification;

class DriveReminder extends Notification
{
    public function __construct(protected DonationDrive $drive) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Reminder: your donation drive is tomorrow.',
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')} · {$this->drive->timeRange()}",
            'drive_id' => $this->drive->id,
            'icon' => 'calendar',
        ];
    }
}
