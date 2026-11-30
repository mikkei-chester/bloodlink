<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a blood bank's staff that someone with an open request at their facility has just received that
 * blood type on another request, so they confirm the need before releasing. It never says which facility
 * released, and it closes nothing: the need may be for another patient, or split between blood banks.
 */
class RequesterReceivedElsewhere extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    /** @param BloodRequest $bloodRequest the receiving staff's own request, still open */
    public function __construct(protected BloodRequest $bloodRequest) {}

    public function toArray($notifiable): array
    {
        $bags = $this->bloodRequest->units_needed;

        return [
            'title' => "The requester of request #{$this->bloodRequest->id} has received {$this->bloodRequest->blood_type_needed} blood on another request.",
            'subtitle' => "Confirm they still need {$bags} bag".($bags === 1 ? '' : 's')." for {$this->bloodRequest->hospital_location} before releasing.",
            'request_id' => $this->bloodRequest->id,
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
