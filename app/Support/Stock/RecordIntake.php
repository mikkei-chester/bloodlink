<?php

namespace App\Support\Stock;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\DonorProfile;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\DonationRecorded;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records bags received outside a drive: from a walk-in donor, a registered member, or another facility.
 * (Drive donations go through LogDriveDonation; bags issued to a request through DispatchBloodRequest.)
 *
 * Bags, counter and movement are written together in one transaction, like every stock change. A
 * registered member's bag is also a donation of theirs (their Donation History, dashboard count and
 * certificates) and starts their waiting period, so donor alerts skip them until they can give again.
 *
 * It knows nothing about HTTP: the caller validates the input (the controller does, from the form) and
 * passes the checked values, so the stock page and the simulation share it. Keys of $data:
 *
 *   blood_type     required, one of the eight types
 *   units          required, a whole number of bags
 *   source         'walk_in' (default), 'drive' (a registered member, stored under its legacy name) or 'transfer'
 *   reference_id   the member's user id; required for 'drive'
 *   transfer_from  the facility's name; required for 'transfer'
 *   walk_in_name   optional, kept in the movement's reference
 *   collected_on   optional date, never in the future; defaults to today
 *   expires_at     optional date from the bag's label; defaults to the collection date plus the shelf life
 *   volume_ml      optional; defaults to the configured bag volume
 *
 * Audit entries are written under whoever is signed in; code that runs without a request signs the acting
 * staff member in first.
 */
class RecordIntake
{
    public function handle(Organization $org, array $data, ?User $actor = null): IntakeResult
    {
        $actorId = ($actor ?? auth()->user())?->id;

        $today = now()->localDate();
        $source = $data['source'] ?? 'walk_in';
        $volume = (int) ($data['volume_ml'] ?? config('blood.bag_volume_ml'));
        $units = (int) $data['units'];

        // Without an expiry date from the bag's label, the bag keeps the configured shelf life from the
        // day it was collected (today unless staff say otherwise). Bags already past it are refused.
        $collectedOn = isset($data['collected_on']) ? Carbon::parse($data['collected_on']) : $today;
        $expiresAt = $data['expires_at'] ?? $collectedOn->copy()->addDays(config('blood.shelf_life_days'))->toDateString();
        if ($expiresAt <= $today->toDateString()) {
            return new IntakeResult(IntakeResult::ALREADY_EXPIRED);
        }

        // A registered donor must be a member; admin and organization accounts are never credited.
        // A transfer names the facility it came from, never a donor.
        $donorId = null;
        $reference = null;
        if ($source === 'drive') {
            if (! User::find($data['reference_id'])?->isMember()) {
                return new IntakeResult(IntakeResult::NOT_A_MEMBER);
            }
            // One person gives one bag per donation, as on a drive; more bags at once go in as a walk-in or transfer.
            if ($units !== (int) config('blood.bags_per_donation')) {
                return new IntakeResult(IntakeResult::ONE_BAG_ONLY);
            }
            $donorId = (int) $data['reference_id'];
            $reference = 'registered donor';
        } elseif ($source === 'transfer') {
            $reference = 'Transfer from '.StockLabels::facilityName($data['transfer_from']);
        } elseif ($source === 'walk_in' && filled($data['walk_in_name'] ?? null)) {
            $reference = 'walk-in: '.trim($data['walk_in_name']);
        }

        $donation = null;
        $numbers = DB::transaction(function () use ($org, $data, $source, $expiresAt, $donorId, $reference, $units, $volume, $collectedOn, $actorId, &$donation) {
            // A registered member's bag is a donation of theirs: it goes into their Donation History,
            // dashboard count and certificates like a drive or request donation, and the bag links to it.
            if ($donorId) {
                $donation = Donation::create([
                    'donor_id' => $donorId,
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'units' => $units,
                    'donation_date' => $collectedOn->toDateString(),
                    'location' => $org->facility_address ?: $org->org_name,
                ]);
            }

            $numbers = [];
            for ($i = 0; $i < $units; $i++) {
                $numbers[] = BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'volume_ml' => $volume,
                    'source' => $source,
                    'donor_id' => $donorId,
                    'donation_id' => $donation?->id,
                    'expires_at' => $expiresAt,
                    'status' => 'available',
                ])->unit_number;
            }

            $stock = BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                ['units_available' => 0]
            );
            $stock->increment('units_available', $units);

            if ($donorId) {
                // Same as a drive donation: giving blood verifies the donor and starts their waiting
                // period, so "Call donors" and request alerts skip them until they can give again.
                // A blood type already on their card is kept, and an older collection date never
                // replaces a newer donation already on record.
                $profile = DonorProfile::firstOrNew(['user_id' => $donorId], ['blood_type' => $data['blood_type']]);
                $profile->fill([
                    'verification_status' => 'approved',
                    'verified_at' => now(),
                    'verified_by' => $actorId,
                ]);
                if (! $profile->last_donation_date || $profile->last_donation_date->lt($collectedOn)) {
                    $profile->last_donation_date = $collectedOn->toDateString();
                }
                // is_available is left alone: a new card defaults to available, and a donor who turned it off keeps that choice.
                $profile->save();
            }

            $via = ['walk_in' => 'a walk-in donor', 'drive' => 'a registered donor', 'transfer' => 'a transfer'][$source]
                .($source === 'transfer' ? ' from '.StockLabels::facilityName($data['transfer_from']) : '');
            AuditLog::record('Stock Intake', "Added {$units} bag(s) of {$data['blood_type']} from {$via} (".StockLabels::bagRange($numbers).').');

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $data['blood_type'],
                'type' => 'INTAKE',
                'change' => $units,
                'user_id' => $actorId,
                'reference' => $reference ?? str_replace('_', ' ', $source),
            ]);

            return $numbers;
        });

        $donation?->donor?->notify(new DonationRecorded($donation));

        return new IntakeResult(IntakeResult::RECORDED, $numbers, $donation);
    }
}
