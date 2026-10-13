<?php

namespace App\Notifications;

use App\Models\DriveDonation;
use Illuminate\Notifications\Notification;

class DriveDonationRecorded extends Notification
{
    public function __construct(protected DriveDonation $donation) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $drive = $this->donation->drive;

        return [
            'title' => 'Thank you! Your donation was recorded.',
            'subtitle' => "{$this->donation->units_donated} unit(s) of {$this->donation->blood_type}" . ($drive ? " · {$drive->title}" : ''),
            'drive_id' => $this->donation->drive_id,
            'icon' => 'check',
        ];
    }
}
