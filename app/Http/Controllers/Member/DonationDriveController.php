<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\DonationDrive;
use App\Models\DriveSignup;
use App\Support\DriveBloodTypes;
use App\Support\DriveCalendar;
use App\Support\MapLinks;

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

        return view('member.drives.index', compact('drives'));
    }

    /**
     * Public landing-page finder: upcoming drives. Those without coordinates are listed but get no map pin.
     */
    public function publicIndex()
    {
        // Blood types a drive asks for (DriveBloodTypes). Without an organizer's choice the answer depends
        // only on the organization's stock, so it is worked out once per organization.
        $byOrg = [];
        $needed = function (DonationDrive $d) use (&$byOrg) {
            if ($d->bloodTypes->isNotEmpty()) {
                return DriveBloodTypes::neededFor($d);
            }

            return $byOrg[$d->organization_id] ??= DriveBloodTypes::neededFor($d);
        };

        $drives = DonationDrive::with(['organization.bloodStock', 'bloodTypes'])
            ->withCount('activeSignups')
            ->upcoming()
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->orderBy('date')
            ->orderBy('start_time')
            ->get()
            ->map(function ($d) use ($needed) {
                $types = $needed($d);

                return [
                    'id' => $d->id,
                    'name' => $d->title,
                    'org' => $d->organization->org_name ?? 'Unknown',
                    'address' => $d->address ?: ($d->organization?->facility_address ?: $d->city),
                    'city' => $d->city,
                    'lat' => $d->latitude !== null && $d->longitude !== null ? (float) $d->latitude : null,
                    'lng' => $d->latitude !== null && $d->longitude !== null ? (float) $d->longitude : null,
                    'date' => $d->date->toDateString(),
                    'time' => $d->timeRange(),
                    'ongoing' => $d->status === 'ongoing',
                    // Empty means every type is welcome.
                    'types' => $types['source'] === 'all' ? [] : $types['types'],
                    'spots' => $d->max_signups !== null ? max(0, $d->max_signups - $d->active_signups_count) : null,
                ];
            })
            ->values();

        return view('site.find-drive', [
            'drives' => $drives,
            'today' => now()->localDate()->toDateString(),
        ]);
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
            // Only for a real place: the drive's own pin, else its organization's (never the map's fallback centre).
            'map_links' => $drive->latitude !== null && $drive->longitude !== null
                ? MapLinks::for((float) $drive->latitude, (float) $drive->longitude)
                : MapLinks::for(
                    $org?->latitude !== null ? (float) $org->latitude : null,
                    $org?->longitude !== null ? (float) $org->longitude : null,
                ),
        ];

        // Without a real pin the map would show its made-up centre, so the page leaves the map out.
        $driveData['has_pin'] = $driveData['map_links'] !== null;

        return view('member.drives.show', ['drive' => $driveData]);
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
