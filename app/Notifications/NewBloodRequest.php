<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a blood bank's team that a member sent them a blood request. It does not name the requester:
 * staff see who asked on the request page itself, behind their sign-in, not in an email.
 */
class NewBloodRequest extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected BloodRequest $bloodRequest) {}

    public function toArray($notifiable): array
    {
        $r = $this->bloodRequest;
        $bags = $r->units_needed;

        return [
            'title' => "New request #{$r->id}: {$bags} bag".($bags === 1 ? '' : 's')." of {$r->blood_type_needed}.",
            'subtitle' => $r->hospital_location
                .($r->expires_at ? ' · needed by '.$r->expires_at->format('j M Y') : '')
                .'. Confirm its priority before releasing bags.',
            'request_id' => $r->id,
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
