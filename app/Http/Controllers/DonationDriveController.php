<?php

namespace App\Http\Controllers;

use App\Models\DonationDrive;

class DonationDriveController extends Controller
{
    public function index()
    {
        $driveModels = DonationDrive::with(['organization.bloodStock'])
            ->upcoming()
            ->orderBy('date')
            ->get();

        $soonestId = $driveModels->first()?->id;

        $drives = $driveModels->map(fn ($d) => [
            'id' => $d->id,
            'name' => $d->title,
            'org' => $d->organization->org_name ?? 'Unknown',
            'city' => $d->city,
            'date' => $d->date->format('M j, Y'),
            'date_iso' => $d->date->toDateString(),
            'time' => $d->timeRange(),
            'featured' => $d->id === $soonestId,
            'types' => $d->organization
            ? $d->organization->bloodStock->where('units_available', '>', 0)->pluck('blood_type')->values()->toArray()
            : [],
        ]);

        return view('ui.findDonationDrive', compact('drives'));
    }

    /**
     * Public landing-page finder: upcoming drives. Those without coordinates are listed but get no map pin.
     */
    public function publicIndex()
    {
        $drives = DonationDrive::with('organization')
            ->upcoming()
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->orderBy('date')
            ->get()
            ->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->title,
                'org' => $d->organization->org_name ?? 'Unknown',
                'address' => $d->organization?->facility_address ?: $d->city,
                'city' => $d->city,
                'lat' => $d->latitude !== null && $d->longitude !== null ? (float) $d->latitude : null,
                'lng' => $d->latitude !== null && $d->longitude !== null ? (float) $d->longitude : null,
                'date' => $d->date->toDateString(),
                'time' => $d->timeRange(),
            ])
            ->values();

        $cities = $drives->pluck('city')->unique()->take(3)->values();

        return view('landingPage.find-drive', compact('drives', 'cities'));
    }

    public function show(DonationDrive $drive)
    {
        $drive->load(['organization.bloodStock', 'driveDonations']);
        $org = $drive->organization;

        $soonestId = DonationDrive::upcoming()->orderBy('date')->value('id');

        $driveData = [
            'id' => $drive->id,
            'name' => $drive->title,
            'org' => $org->org_name ?? 'Unknown',
            'city' => $drive->city,
            'address' => $org->facility_address ?: $drive->city,
            'lat' => (float) ($drive->latitude ?? $org->latitude ?? 10.3157),
            'lng' => (float) ($drive->longitude ?? $org->longitude ?? 123.8854),
            'date' => $drive->date->format('M j, Y'),
            'time' => $drive->timeRange(),
            'featured' => $drive->id === $soonestId,
            'types' => $org ? $org->bloodStock->where('units_available', '>', 0)->pluck('blood_type')->values() : collect(),
            'description' => $drive->description ?: 'No additional details provided for this drive.',
            'contact_phone' => $org->phone ?? 'Not provided',
            'donations_logged' => $drive->driveDonations->count(),
        ];

        return view('ui.donationDriveDetails', ['drive' => $driveData]);
    }
}