<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\DonationDrive;
use App\Models\DriveSignup;
use App\Support\DriveBloodTypes;
use App\Support\DriveCalendar;

class DonationDriveController extends Controller
{
    public function index()
    {
        $driveModels = DonationDrive::with(['organization.bloodStock', 'bloodTypes'])
            ->withCount('activeSignups')
            ->upcoming()
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->orderBy('date')
            ->get();

        $today = now()->localDate()->toDateString();

        $soonestId = $driveModels->first()?->id;

        $signedUpIds = DriveSignup::where('user_id', auth()->id())
            ->where('status', 'signed_up')
            ->pluck('drive_id')
            ->all();

        $drives = $driveModels->map(fn ($d) => [
            'signed_up' => in_array($d->id, $signedUpIds),
            'month' => $d->date->format('M'),
            'day' => $d->date->format('j'),
            'weekday' => $d->date->format('l'),
            'is_today' => $d->date->toDateString() === $today,
            'signup_count' => $d->active_signups_count,
            'max_signups' => $d->max_signups,
            'signups_open' => $d->signupsOpen(),
            'is_full' => $d->max_signups !== null && $d->active_signups_count >= $d->max_signups,
            'id' => $d->id,
            'name' => $d->title,
            'org' => $d->organization->org_name ?? 'Unknown',
            'city' => $d->city,
            'date' => $d->date->format('M j, Y'),
            'date_iso' => $d->date->toDateString(),
            'time' => $d->timeRange(),
            'featured' => $d->id === $soonestId,
            'types' => DriveBloodTypes::neededFor($d)['types'],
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
        $drive->load(['organization.bloodStock', 'driveDonations', 'bloodTypes']);
        $needed = DriveBloodTypes::neededFor($drive);
        $org = $drive->organization;

        $soonestId = DonationDrive::upcoming()->orderBy('date')->value('id');

        $signupCount = $drive->activeSignups()->count();
        $signedUp = $drive->activeSignups()->where('user_id', auth()->id())->exists();
        $isFull = $drive->max_signups !== null && $signupCount >= $drive->max_signups;

        $driveData = [
            'id' => $drive->id,
            'name' => $drive->title,
            'org' => $org->org_name ?? 'Unknown',
            'city' => $drive->city,
            'address' => $drive->address ? $drive->address.', '.$drive->city : $drive->city,
            'lat' => (float) ($drive->latitude ?? $org->latitude ?? 10.3157),
            'lng' => (float) ($drive->longitude ?? $org->longitude ?? 123.8854),
            'date' => $drive->date->format('M j, Y'),
            'time' => $drive->timeRange(),
            'featured' => $drive->id === $soonestId,
            'types' => $needed['types'],
            'types_source' => $needed['source'],
            'donor_notes' => $drive->donor_notes,
            'description' => $drive->description ?: 'No additional details provided for this drive.',
            'contact_name' => $drive->contact_name,
            'contact_phone' => $drive->contact_phone ?: ($org->phone ?? 'Not provided'),
            'donations_logged' => $drive->driveDonations->count(),
            'status' => $drive->status,
            'signup_count' => $signupCount,
            'max_signups' => $drive->max_signups,
            'signed_up' => $signedUp,
            'signups_open' => $drive->signupsOpen(),
            'is_full' => $isFull,
            'calendar_google' => DriveCalendar::googleUrl($drive),
        ];

        return view('ui.donationDriveDetails', ['drive' => $driveData]);
    }

    /**
     * The drive as a calendar file for phones and desktop calendars (made here, nothing is sent anywhere).
     */
    public function calendar(DonationDrive $drive)
    {
        $drive->load('organization');

        return response(DriveCalendar::ics($drive), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="blood-drive-'.$drive->id.'.ics"',
        ]);
    }
}
