<?php

namespace App\Support\Stock;

use App\Models\AuditLog;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\DriveDonationRecorded;
use Illuminate\Support\Facades\DB;

/**
 * Logs one person's visit to a drive. When they attended, the bag goes into stock (bag, counter and
 * movement in one transaction, expiring the shelf life after the drive's date), a registered donor is
 * verified and starts their waiting period, and they are told the donation is on record. A no-show is
 * recorded as a row and nothing else.
 *
 * It knows nothing about HTTP: the caller validates the input and passes the checked values, so the
 * drive page, the check-in page and the simulation share it. The caller also keeps one person from being
 * logged twice for the same drive (a validation rule, not a constraint in this class). Keys of $data:
 *
 *   blood_type     required, one of the eight types
 *   attended       required, true or false
 *   donor_id       optional user id of a registered member; none means a walk-in
 *   walk_in_name   optional, shown in the audit entry for a walk-in
 *
 * Audit entries are written under whoever is signed in; code that runs without a request signs the acting
 * staff member in first.
 */
class LogDriveDonation
{
    public function handle(Organization $org, DonationDrive $drive, array $data, ?User $actor = null): DriveDonationResult
    {
        $actorId = ($actor ?? auth()->user())?->id;

        if ($drive->status === 'cancelled') {
            return new DriveDonationResult(DriveDonationResult::DRIVE_CANCELLED);
        }

        if (! empty($data['donor_id']) && ! User::find($data['donor_id'])->isMember()) {
            return new DriveDonationResult(DriveDonationResult::NOT_A_MEMBER);
        }

        $data['drive_id'] = $drive->id;
        // One person gives one bag of whole blood per donation; the number is not typed in.
        $data['units_donated'] = (int) config('blood.bags_per_donation');

        $donation = DB::transaction(function () use ($org, $drive, $data, $actorId) {
            $donation = DriveDonation::create($data);

            $donorLabel = $donation->donor_id ? "donor #{$donation->donor_id}" : ($data['walk_in_name'] ?? 'a walk-in');
            AuditLog::record('Donation Logged', "Logged {$data['units_donated']} bag of {$data['blood_type']} from {$donorLabel} at drive #{$drive->id}.");

            if ($data['attended']) {
                // One bag record per bag donated, expiring the shelf life after the drive.
                for ($i = 0; $i < $data['units_donated']; $i++) {
                    BloodUnit::create([
                        'organization_id' => $org->id,
                        'blood_type' => $data['blood_type'],
                        'source' => 'drive',
                        'donor_id' => $data['donor_id'] ?? null,
                        'drive_donation_id' => $donation->id,
                        'expires_at' => $drive->date->copy()->addDays(config('blood.shelf_life_days'))->toDateString(),
                        'status' => 'available',
                    ]);
                }

                BloodStock::firstOrCreate(
                    ['organization_id' => $org->id, 'blood_type' => $data['blood_type']],
                    ['units_available' => 0]
                )->increment('units_available', $data['units_donated']);

                StockMovement::create([
                    'organization_id' => $org->id,
                    'blood_type' => $data['blood_type'],
                    'type' => 'INTAKE',
                    'change' => $data['units_donated'],
                    'user_id' => $actorId,
                    'drive_id' => $drive->id,
                    'reference' => "donation drive · drive:#{$drive->id}",
                ]);

                if (! empty($data['donor_id'])) {
                    // Donating verifies the donor. A blood type already on their card is kept;
                    // the type logged here is only used when they have no card yet.
                    $profile = DonorProfile::firstOrNew(
                        ['user_id' => $data['donor_id']],
                        ['blood_type' => $data['blood_type']]
                    );

                    $profile->fill([
                        'verification_status' => 'approved',
                        'verified_at' => now(),
                        'verified_by' => $actorId,
                        // is_available is left alone: a new card defaults to available, and a donor who
                        // turned it off on their card keeps that choice.
                    ]);
                    // An older drive logged late never replaces a newer donation already on record
                    // (as Record intake does), or donor alerts would reach them inside their wait.
                    if (! $profile->last_donation_date || $profile->last_donation_date->lt($drive->date)) {
                        $profile->last_donation_date = $drive->date;
                    }
                    $profile->save();

                    // Tell the donor their donation is on record.
                    User::find($data['donor_id'])?->notify(new DriveDonationRecorded($donation));
                }
            }

            return $donation;
        });

        return new DriveDonationResult(DriveDonationResult::LOGGED, $donation);
    }
}
