<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BloodRequestStatusUpdated extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected BloodRequest $bloodRequest,
        protected string $event,
        protected ?string $extra = null
    ) {}

    public function toArray($notifiable): array
    {
        $messages = [
            'priority_confirmed' => "The blood bank set your request's priority to {$this->extra}.",
            'dispatched' => 'Great news — your request has been fulfilled!',
            'awaiting_stock' => 'Your request is waiting for stock to become available.',
            'expired' => 'Your request has expired and was closed.',
        ];

        $subtitle = "{$this->bloodRequest->blood_type_needed} · {$this->bloodRequest->hospital_location}";

        // On a release, "extra" is how many other requests for the same type the requester still has open.
        if ($this->event === 'dispatched' && (int) $this->extra > 0) {
            $one = (int) $this->extra === 1;
            $subtitle .= ". You still have {$this->extra} other open {$this->bloodRequest->blood_type_needed} request".($one ? '' : 's')
                .'. Cancel '.($one ? 'it' : 'any').' you no longer need.';
        }

        return [
            'title' => $messages[$this->event] ?? 'Your blood request was updated.',
            'subtitle' => $subtitle,
            'request_id' => $this->bloodRequest->id,
            // Which step this was, so My Requests can date the step (App\Support\RequestProgress).
            'event' => $this->event,
            'icon' => match ($this->event) {
                'dispatched' => 'check',
                'awaiting_stock' => 'drop',
                default => 'star',
            },
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.my-requests');
    }

    protected function mailAction(): string
    {
        return 'See your requests';
    }
}
