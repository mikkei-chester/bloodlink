<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\DonationDrive;
use App\Models\DonorCall;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\DonorsNeeded;
use App\Notifications\NewDriveNearby;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Tells donors who could help that blood is needed: for one request the blood bank cannot fill
 * from stock, or when an organization calls donors for a blood type it is short of.
 *
 * A donor is told only if they are a member with a donor card that was not rejected, marked
 * available, able to give again (config('blood.donation_interval_months')), and living in the same
 * city as the blood bank. Nobody is told twice about the same request.
 */
class DonorAlerts
{
    /**
     * Members who could give to the given donor blood types in a city, nearest-to-eligible first.
     * $eligibleOn is the day they must be able to give by (today unless given, e.g. a drive's date).
     * With $driveAnnouncement, members who turned drive announcements off are left out.
     *
     * @param  array<int, string>  $donorTypes
     * @param  array<int, int>  $exceptIds
     * @return Collection<int, User>
     */
    public static function matchingDonors(array $donorTypes, ?string $city, array $exceptIds = [], ?string $eligibleOn = null, bool $driveAnnouncement = false): Collection
    {
        // Every way the city may have been written ("Davao", "City of Davao" before the city list), see PhilippinePlaces.
        $spellings = PhilippinePlaces::spellings($city);
        if ($donorTypes === [] || $spellings === []) {
            return collect();
        }

        $day = $eligibleOn ? Carbon::parse($eligibleOn) : now()->localDate();
        $lastAllowed = $day->subMonths((int) config('blood.donation_interval_months'))->toDateString();

        return User::query()
            ->where('role', '!=', 'admin')
            ->whereNull('suspended_at')   // a suspended member is not called
            ->whereDoesntHave('organization')
            ->whereIn(DB::raw('LOWER(TRIM(city))'), $spellings)
            ->whereNotIn('id', $exceptIds)
            ->when($driveAnnouncement, fn ($q) => $q->where('drive_announcements', true))
            ->whereHas('donorProfile', fn ($q) => $q
                ->whereIn('blood_type', $donorTypes)
                ->where('is_available', true)
                ->where('verification_status', '!=', 'rejected')
                ->where(fn ($q) => $q->whereNull('last_donation_date')->orWhereDate('last_donation_date', '<=', $lastAllowed)))
            ->orderBy('id')
            ->limit((int) config('blood.donor_alerts.max_recipients'))
            ->get();
    }

    /**
     * Alert donors about a request, once, when the blood bank does not have enough of the type in stock.
     * $usable is the number of bags that could be issued, when the caller already knows it (dispatch);
     * otherwise the stock counter is used. Returns how many donors were told.
     */
    public static function forRequest(BloodRequest $request, ?int $usable = null): int
    {
        if ($request->donors_alerted_at || ! in_array($request->status, ['open', 'awaiting_stock'], true)) {
            return 0;
        }

        $org = $request->organization;
        $inStock = $usable ?? (int) BloodStock::where('organization_id', $request->organization_id)
            ->where('blood_type', $request->blood_type_needed)
            ->value('units_available');

        if (! $org || $inStock >= $request->units_needed) {
            return 0;
        }

        $donors = self::matchingDonors(
            BloodCompatibility::donorsFor($request->blood_type_needed),
            $org->city ?: $request->city,
            array_filter([$request->requester_id]),
        );

        $request->forceFill(['donors_alerted_at' => now()])->save();

        if ($donors->isNotEmpty()) {
            Notification::send($donors, new DonorsNeeded($org, $request->blood_type_needed, $request));
            AuditLog::record('Donors Alerted', "{$donors->count()} matching donor(s) were told about request #{$request->id} ({$request->blood_type_needed}).");
        }

        return $donors->count();
    }

    /**
     * Announce a newly posted drive, once, to donors in the drive's city who can give by its date: of the
     * drive's target blood types if the organizer chose some, otherwise of every type. Members who turned
     * drive announcements off are left out. Returns how many were told.
     */
    public static function forDrive(DonationDrive $drive): int
    {
        if ($drive->donors_announced_at || $drive->status !== 'upcoming'
            || $drive->date->toDateString() < now()->localDate()->toDateString()) {
            return 0;
        }

        $types = $drive->bloodTypes()->pluck('blood_type')->all() ?: DriveBloodTypes::ALL;

        $donors = self::matchingDonors($types, $drive->city, [], $drive->date->toDateString(), driveAnnouncement: true);

        $drive->forceFill(['donors_announced_at' => now()])->save();

        if ($donors->isNotEmpty()) {
            Notification::send($donors, new NewDriveNearby($drive));
            AuditLog::record('Drive Announced', "{$donors->count()} donor(s) in {$drive->city} were told about drive \"{$drive->title}\".");
        }

        return $donors->count();
    }

    /**
     * When the organization last called donors for a blood type, if it is still too soon to call again.
     */
    public static function lastCallWithinCooldown(Organization $org, string $bloodType): ?DonorCall
    {
        return DonorCall::where('organization_id', $org->id)
            ->where('blood_type', $bloodType)
            ->where('created_at', '>=', now()->subHours((int) config('blood.donor_alerts.call_cooldown_hours')))
            ->latest()
            ->first();
    }

    /**
     * An organization calls donors of one blood type to restock it. Returns how many were told.
     */
    public static function call(Organization $org, string $bloodType, User $by): int
    {
        $donors = self::matchingDonors([$bloodType], $org->city);

        $nextDrive = DonationDrive::where('organization_id', $org->id)
            ->whereIn('status', ['upcoming', 'ongoing'])
            ->whereDate('date', '>=', now()->localDate()->toDateString())
            ->orderBy('date')
            ->first();

        DonorCall::create([
            'organization_id' => $org->id,
            'blood_type' => $bloodType,
            'user_id' => $by->id,
            'recipients' => $donors->count(),
        ]);

        if ($donors->isNotEmpty()) {
            Notification::send($donors, new DonorsNeeded($org, $bloodType, null, $nextDrive));
        }

        AuditLog::record('Donors Called', "Called donors for {$bloodType}: {$donors->count()} matching donor(s) in ".($org->city ?: 'an unknown city').' were told.');

        return $donors->count();
    }
}
