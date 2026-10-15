<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DriveCancelled extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DonationDrive $drive) {}

    public function toArray($notifiable): array
    {
        return [
            'title' => 'A drive you signed up for was cancelled.',
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')}",
            'drive_id' => $this->drive->id,
            'icon' => 'x',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.findDonationDrive');
    }

    protected function mailAction(): string
    {
        return 'Find another drive';
    }
}
