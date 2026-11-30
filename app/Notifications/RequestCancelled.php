<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Tells a blood bank's staff that the requester withdrew a request sent to them. It names nobody. */
class RequestCancelled extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected BloodRequest $bloodRequest, protected bool $accountDeleted = false) {}

    public function toArray($notifiable): array
    {
        $bags = $this->bloodRequest->units_needed;

        return [
            'title' => "Request #{$this->bloodRequest->id} was cancelled ".($this->accountDeleted ? "because the requester's account was deleted." : 'by the requester.'),
            'subtitle' => "{$this->bloodRequest->blood_type_needed} · {$bags} bag".($bags === 1 ? '' : 's')." · {$this->bloodRequest->hospital_location}. No bags are needed.",
            'request_id' => $this->bloodRequest->id,
            // Where the organization's notification list links to.
            'link' => 'request',
            'icon' => 'drop',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('organization.requests.show', $this->bloodRequest->id);
    }

    protected function mailAction(): string
    {
        return 'Open the request';
    }
}
