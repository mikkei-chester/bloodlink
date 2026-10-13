<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Notifications\Notification;

class DriveCancelled extends Notification
{
    public function __construct(protected DonationDrive $drive) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'A drive you signed up for was cancelled.',
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')}",
            'drive_id' => $this->drive->id,
            'icon' => 'x',
        ];
    }
}
