<?php

namespace App\Notifications;

use App\Models\DonationDrive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Reminds a member signed up for a drive: the day before ('tomorrow') and on the morning of the drive ('today').
 */
class DriveReminder extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected DonationDrive $drive, protected string $when = 'tomorrow') {}

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->when === 'today'
                ? 'Today is your donation drive. Eat a full meal and drink water before you go.'
                : 'Reminder: your donation drive is tomorrow.',
            'subtitle' => "{$this->drive->title} · {$this->drive->date->format('M j, Y')} · {$this->drive->timeRange()}"
                .($this->drive->address ? " · {$this->drive->address}" : ''),
            'when' => $this->when,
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
