<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a requester, once, that their request's need-by date is tomorrow and it is still not filled, so
 * they can contact the other facilities My Requests lists before it closes (bloodlink:expire-requests).
 * Kept apart from BloodRequestStatusUpdated because it is a warning, not a step on My Requests.
 */
class RequestClosingSoon extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(protected BloodRequest $bloodRequest) {}

    public function toArray($notifiable): array
    {
        $request = $this->bloodRequest;
        $bags = $request->units_needed;

        return [
            'title' => 'Your blood request has not been filled yet and closes after tomorrow.',
            'subtitle' => "{$bags} bag".($bags === 1 ? '' : 's')." of {$request->blood_type_needed} · {$request->hospital_location}."
                .($request->status === 'awaiting_stock'
                    ? ' My Requests lists other facilities that may have it in stock.'
                    : ' The blood bank has not released it yet; you may want to contact them.'),
            'request_id' => $request->id,
            'icon' => 'drop',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return route('ui.my-requests');
    }

    protected function mailAction(): string
    {
        return 'See your request';
    }
}
