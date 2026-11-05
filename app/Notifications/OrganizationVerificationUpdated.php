<?php

namespace App\Notifications;

use App\Models\Organization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells an organization's owner that an administrator approved or rejected the registration.
 * Approved opens the organization dashboard; rejected opens the application page, which shows the
 * reviewer's note and lets them send a new document.
 */
class OrganizationVerificationUpdated extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected Organization $organization,
        protected string $status
    ) {}

    public function toArray($notifiable): array
    {
        $approved = $this->status === 'approved';

        return [
            'title' => $approved
                ? "{$this->organization->org_name} is approved on BloodLink"
                : "{$this->organization->org_name}'s registration needs another look",
            'subtitle' => $approved
                ? 'You can now manage blood requests, stock and donation drives.'
                : ($this->organization->rejection_note
                    ? "Reviewer's note: {$this->organization->rejection_note}"
                    : 'Open your application to see what to send again.'),
            'organization_id' => $this->organization->id,
            'event' => $approved ? 'approved' : 'rejected',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return $this->status === 'approved'
            ? route('organization.dashboard')
            : route('organizations.show', $this->organization);
    }

    protected function mailAction(): string
    {
        return $this->status === 'approved' ? 'Open your dashboard' : 'Open your application';
    }
}
