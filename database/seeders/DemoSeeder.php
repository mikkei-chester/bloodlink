<?php

namespace Database\Seeders;

use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Models\BloodUnit;
use App\Models\DonationDrive;
use App\Models\DonorProfile;
use App\Models\DriveDonation;
use App\Models\Organization;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Sample data for demonstrations. Opt-in: it only runs when asked for.
 *
 *     php artisan db:seed --class=DemoSeeder
 *
 * Every account it creates ends in @bloodlink.demo and has the password "password".
 * Running it again does nothing if the demo organization already exists.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // These accounts have the known password "password": never create them on a live site,
        // even through migrate --seed --force.
        if (app()->isProduction()) {
            $this->command?->error('Refused: this seeder creates accounts with a known password and does not run in production.');

            return;
        }

        if (User::where('email', 'bloodbank@bloodlink.demo')->exists()) {
            $this->command?->info('Demo data is already present. Nothing was added.');

            return;
        }

        $account = fn (string $name, string $email, array $extra = []) => User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'requester',
            'email_verified_at' => now(),
        ] + $extra);

        // ---- An approved blood bank
        $orgUser = $account('Demo Blood Bank Staff', 'bloodbank@bloodlink.demo');
        $org = Organization::create([
            'user_id' => $orgUser->id,
            'org_name' => 'Demo City Blood Bank',
            'org_type' => 'blood_bank',
            'verification_status' => 'approved',
            'verified_at' => now(),
            'phone' => '(082) 555 0100',
            'representative' => 'Demo Representative',
            'position' => 'Blood Bank Supervisor',
            'city' => 'Davao City',
            'has_blood_storage' => true,
            'facility_name' => 'Demo City Blood Bank',
            'facility_address' => 'J.P. Laurel Ave, Davao City',
            'latitude' => 7.0731,
            'longitude' => 125.6128,
        ]);

        // ---- Donors and a requester
        $donors = collect([
            ['Demo Donor One', 'donor1@bloodlink.demo', 'O+', 'approved'],
            ['Demo Donor Two', 'donor2@bloodlink.demo', 'A+', 'approved'],
            ['Demo Donor Three', 'donor3@bloodlink.demo', 'B-', 'pending'],
        ])->map(function ($row) use ($account) {
            [$name, $email, $type, $status] = $row;
            $user = $account($name, $email, ['city' => 'Davao City', 'phone' => '0917 555 0100']);

            DonorProfile::create([
                'user_id' => $user->id,
                'blood_type' => $type,
                'verification_status' => $status,
                'verified_at' => $status === 'approved' ? now() : null,
                'is_available' => true,
            ]);

            return $user;
        });

        $requester = $account('Demo Requester', 'requester@bloodlink.demo', ['city' => 'Davao City', 'phone' => '0917 555 0199']);

        // ---- Stock, through the ledger: units, counter and movement together
        $intake = function (string $type, int $units, int $expiresInDays, string $source = 'walk_in', ?int $donorId = null, string $reference = 'demo intake', ?int $driveDonationId = null, ?int $driveId = null) use ($org, $orgUser) {
            for ($i = 0; $i < $units; $i++) {
                BloodUnit::create([
                    'organization_id' => $org->id,
                    'blood_type' => $type,
                    'source' => $source,
                    'donor_id' => $donorId,
                    'drive_donation_id' => $driveDonationId,
                    'expires_at' => now()->localDate()->addDays($expiresInDays)->toDateString(),
                    'status' => 'available',
                ]);
            }

            BloodStock::firstOrCreate(
                ['organization_id' => $org->id, 'blood_type' => $type],
                ['units_available' => 0]
            )->increment('units_available', $units);

            StockMovement::create([
                'organization_id' => $org->id,
                'blood_type' => $type,
                'type' => 'INTAKE',
                'change' => $units,
                'user_id' => $orgUser->id,
                'drive_id' => $driveId,
                'reference' => $reference,
            ]);
        };

        $intake('O+', 8, 30);
        $intake('A+', 6, 25);
        $intake('B+', 5, 20);
        $intake('AB+', 2, 15);
        $intake('O-', 3, 5);   // expiring soon

        // ---- Drives: one finished with donations, two coming up
        $past = DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Demo Barangay Blood Drive',
            'description' => 'A completed community drive.',
            'city' => 'Davao City',
            'latitude' => 7.0900,
            'longitude' => 125.6100,
            'date' => now()->localDate()->subDays(7)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '15:00',
            'status' => 'completed',
        ]);

        foreach ([[$donors[0], 'O+'], [$donors[1], 'A+']] as [$donor, $type]) {
            $driveDonation = DriveDonation::create([
                'drive_id' => $past->id,
                'donor_id' => $donor->id,
                'blood_type' => $type,
                'units_donated' => 1,
                'attended' => true,
            ]);

            $intake($type, 1, 35, 'drive', $donor->id, "donation drive · drive:#{$past->id}", $driveDonation->id, $past->id);
            $donor->donorProfile->update(['last_donation_date' => $past->date]);
        }

        DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Demo University Blood Drive',
            'description' => 'Open to students, staff and the public.',
            'city' => 'Davao City',
            'latitude' => 7.0560,
            'longitude' => 125.5900,
            'date' => now()->localDate()->addDays(5)->toDateString(),
            'start_time' => '09:00',
            'end_time' => '16:00',
            'status' => 'upcoming',
        ]);

        DonationDrive::create([
            'organization_id' => $org->id,
            'title' => 'Demo City Hall Mobile Drive',
            'description' => 'Mobile unit at City Hall grounds.',
            'city' => 'Davao City',
            'date' => now()->localDate()->addDays(12)->toDateString(),
            'start_time' => '10:00',
            'end_time' => '14:00',
            'status' => 'upcoming',
        ]);

        // ---- Blood requests in three states
        $request = fn (array $attributes) => BloodRequest::create($attributes + [
            'requester_id' => $requester->id,
            'organization_id' => $org->id,
            'hospital_location' => 'Demo General Hospital',
            'city' => 'Davao City',
            'expires_at' => now()->localDate()->addDays(4),
        ]);

        $request(['blood_type_needed' => 'O+', 'units_needed' => 2, 'notes' => 'Scheduled surgery.', 'status' => 'open', 'priority_confirmed' => false]);
        $request(['blood_type_needed' => 'A+', 'units_needed' => 1, 'notes' => 'Transfusion support.', 'status' => 'open', 'priority_confirmed' => true, 'confirmed_urgency' => 'medium']);
        $request(['blood_type_needed' => 'AB-', 'units_needed' => 1, 'notes' => 'Rare type, none in stock.', 'status' => 'awaiting_stock', 'priority_confirmed' => true, 'confirmed_urgency' => 'low']);

        $this->command?->info('Demo data added. Sign in with any @bloodlink.demo account and the password "password":');
        $this->command?->line('  bloodbank@bloodlink.demo (Organization tab), donor1@bloodlink.demo, donor2@bloodlink.demo, donor3@bloodlink.demo, requester@bloodlink.demo');
    }
}
