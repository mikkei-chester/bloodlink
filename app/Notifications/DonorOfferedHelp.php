<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use App\Models\Response;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a blood bank's team that a donor offered to give for one of its requests. The donor's name is
 * shown, as on the request page; their email and phone never are (BloodLink carries every message).
 */
class DonorOfferedHelp extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected BloodRequest $bloodRequest, protected Response $response) {}

    public function toArray($notifiable): array
    {
        $donor = $this->response->donor;
        $type = $donor?->donorProfile?->blood_type;

        return [
            'title' => ($donor?->name ?? 'A donor')." offered to give for request #{$this->bloodRequest->id}.",
            'subtitle' => ($type ? "Donor type {$type}" : 'Donor').", for {$this->bloodRequest->blood_type_needed} needed. Accept or decline the offer on the request page.",
            'request_id' => $this->bloodRequest->id,
            'link' => 'request',
            'icon' => 'heart',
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
