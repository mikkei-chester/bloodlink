<?php

namespace App\Notifications;

use App\Models\DonorProfile;
use Illuminate\Notifications\Notification;

class DonorVerificationUpdated extends Notification
{
    public function __construct(
        protected DonorProfile $donor,
        protected string $status
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        $messages = [
            'approved' => 'Your donor card has been verified!',
            'rejected' => 'Your donor card submission needs attention.',
        ];

        return [
            'title' => $messages[$this->status] ?? 'Your donor status was updated.',
            'subtitle' => "Blood type: {$this->donor->blood_type}",
            'donor_id' => $this->donor->id,
            'icon' => $this->status === 'approved' ? 'star' : 'drop',
        ];
    }
}