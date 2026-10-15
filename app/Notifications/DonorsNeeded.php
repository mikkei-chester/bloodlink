<?php

namespace App\Notifications;

use App\Models\BloodRequest;
use App\Models\DonationDrive;
use App\Models\Organization;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Tells a matching donor that blood they can give is needed: for a request the blood bank cannot
 * fill from stock, or because the blood bank called donors to restock a type. Never names the
 * person who asked for blood.
 */
class DonorsNeeded extends Notification implements ShouldQueue
{
    use AlsoSentByEmail;

    public function __construct(
        protected Organization $organization,
        protected string $bloodType,
        protected ?BloodRequest $bloodRequest = null,
        protected ?DonationDrive $drive = null,
    ) {}

    public function toArray($notifiable): array
    {
        $place = $this->organization->org_name.($this->organization->city ? ", {$this->organization->city}" : '');

        if ($this->bloodRequest) {
            $bags = $this->bloodRequest->units_needed;

            return [
                'title' => "{$this->bloodType} blood is needed at {$this->organization->org_name}. Your blood type can help.",
                'subtitle' => "{$bags} bag".($bags === 1 ? '' : 's')." for a patient · {$place}. Offer to help on Help a Request.",
                'request_id' => $this->bloodRequest->id,
                'icon' => 'droplet',
            ];
        }

        return [
            'title' => "{$this->organization->org_name} is running low on {$this->bloodType} blood.",
            'subtitle' => $this->drive
                ? "Donate at {$this->drive->title} on {$this->drive->date->format('M j, Y')} · {$this->drive->timeRange()}."
                : "Visit the blood bank to donate · {$place}.",
            'organization_id' => $this->organization->id,
            'drive_id' => $this->drive?->id,
            'icon' => 'droplet',
        ];
    }

    protected function mailUrl($notifiable): ?string
    {
        return match (true) {
            (bool) $this->bloodRequest => route('requests.index'),
            (bool) $this->drive => route('ui.donationDriveDetails', $this->drive),
            default => route('ui.findDonationDrive'),
        };
    }

    protected function mailAction(): string
    {
        return $this->bloodRequest ? 'Offer to help' : ($this->drive ? 'See the drive' : 'Find a drive');
    }
}
