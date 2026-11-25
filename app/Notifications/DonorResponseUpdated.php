<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a donor what the blood bank did with their offer to help on a request:
 * confirmed, declined, or donation recorded ($event).
 *
 * Bell entry at once, email through the queue (AlsoSentByEmail). The requester is never named.
 */
class DonorResponseUpdated extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected BloodRequest $bloodRequest,
        protected string $event
    ) {}

    public function toArray($notifiable): array
    {
        $messages = [
            'confirmed' => 'The blood bank confirmed you as a donor. Please arrange your visit with them.',
            'declined' => 'The blood bank does not need your donation for this request. Thank you for offering.',
            'donated' => 'Thank you! Your donation was recorded.',
        ];

        return [
            'title' => $messages[$this->event] ?? 'Your offer to donate was updated.',
            'subtitle' => "{$this->bloodRequest->blood_type_needed} · {$this->bloodRequest->hospital_location}",
            'request_id' => $this->bloodRequest->id,
            'icon' => $this->event === 'declined' ? 'drop' : 'check',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('requests.index');
    }

    protected function mailAction(): string
    {
        return 'Open requests';
    }
}
