<?php

namespace App\Notifications;

use App\Models\DonorProfile;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a member that an administrator approved or rejected their donor card ($status).
 *
 * Bell entry at once, email through the queue (AlsoSentByEmail).
 */
class DonorVerificationUpdated extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected DonorProfile $donor,
        protected string $status
    ) {}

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

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.profile');
    }

    protected function mailAction(): string
    {
        return 'See your profile';
    }
}
