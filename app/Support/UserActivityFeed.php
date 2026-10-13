<?php

namespace App\Support;

use App\Models\DriveDonation;
use App\Models\DriveSignup;
use App\Models\User;
use Illuminate\Support\Collection;

class UserActivityFeed
{
    /**
     * A user's activity, newest first: what they did themselves (account, donor card,
     * blood requests, drive donations) plus the notifications sent to them.
     *
     * Each entry: type (account|request|donation), icon, color, label, desc, at.
     */
    public static function forUser(User $user, ?int $limit = null): Collection
    {
        $entries = collect();

        $entries->push([
            'type' => 'account',
            'icon' => 'person-plus-fill',
            'color' => 'muted',
            'label' => 'Account created',
            'desc' => 'You joined BloodLink.',
            'at' => $user->created_at,
        ]);

        $profile = $user->donorProfile;
        if ($profile && $profile->id_document_path) {
            $entries->push([
                'type' => 'account',
                'icon' => 'card-checklist',
                'color' => 'warning',
                'label' => 'Donor card submitted',
                'desc' => "Blood type: {$profile->blood_type}",
                'at' => $profile->created_at,
            ]);
        }

        $requests = $user->bloodRequests()->latest()->when($limit, fn ($q) => $q->limit($limit))->get();
        foreach ($requests as $request) {
            $entries->push([
                'type' => 'request',
                'icon' => 'file-earmark-plus',
                'color' => 'primary',
                'label' => 'Blood request posted',
                'desc' => "{$request->units_needed} unit(s) of {$request->blood_type_needed} · {$request->hospital_location}",
                'at' => $request->created_at,
            ]);
        }

        $donations = DriveDonation::with('drive')
            ->where('donor_id', $user->id)
            ->where('attended', true)
            ->latest()
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get();
        foreach ($donations as $donation) {
            $entries->push([
                'type' => 'donation',
                'icon' => 'droplet-fill',
                'color' => 'success',
                'label' => 'Donation recorded',
                'desc' => "{$donation->units_donated} unit(s) of {$donation->blood_type}".($donation->drive ? " at {$donation->drive->title}" : ''),
                'at' => $donation->created_at,
            ]);
        }

        $signups = DriveSignup::with('drive')
            ->where('user_id', $user->id)
            ->where('status', 'signed_up')
            ->latest('updated_at')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->get();
        foreach ($signups as $signup) {
            $entries->push([
                'type' => 'donation',
                'icon' => 'calendar-check',
                'color' => 'primary',
                'label' => 'Signed up for a drive',
                'desc' => $signup->drive ? "{$signup->drive->title} · {$signup->drive->date->format('M j, Y')}" : '',
                'at' => $signup->updated_at,
            ]);
        }

        $requestDonations = $user->donations()->latest()->when($limit, fn ($q) => $q->limit($limit))->get();
        foreach ($requestDonations as $donation) {
            $entries->push([
                'type' => 'donation',
                'icon' => 'droplet-fill',
                'color' => 'success',
                'label' => 'Donation recorded',
                'desc' => ($donation->blood_type ? "{$donation->units} unit(s) of {$donation->blood_type} at " : 'At ').$donation->location,
                'at' => $donation->created_at,
            ]);
        }

        $notifications = $user->notifications()->latest()->when($limit, fn ($q) => $q->limit($limit))->get();
        foreach ($notifications as $notification) {
            $isRequest = str_contains($notification->type, 'BloodRequest');
            $isResponse = str_contains($notification->type, 'DonorResponse') || str_contains($notification->type, 'Drive');

            $entries->push([
                'type' => $isRequest ? 'request' : ($isResponse ? 'donation' : 'account'),
                'icon' => $isRequest ? 'clipboard2-pulse' : ($isResponse ? 'heart-pulse-fill' : 'check-circle-fill'),
                'color' => $isRequest ? 'primary' : 'success',
                'label' => $notification->data['title'] ?? 'Notification',
                'desc' => $notification->data['subtitle'] ?? $notification->data['message'] ?? '',
                'at' => $notification->created_at,
            ]);
        }

        $entries = $entries->sortByDesc('at')->values();

        return $limit ? $entries->take($limit) : $entries;
    }
}
