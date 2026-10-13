<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Notifications\Notification;

class DonorResponseUpdated extends Notification
{
    public function __construct(
        protected BloodRequest $bloodRequest,
        protected string $event
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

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
}
