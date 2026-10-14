<?php

namespace Database\Seeders;

use App\Models\BloodRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * DEMO DATA ONLY: made-up past blood requests so the demand chart and forecast have something to show.
 * Opt-in, and it needs DemoSeeder to have run first:
 *
 *     php artisan db:seed --class=DemoSeeder
 *     php artisan db:seed --class=DemandHistoryDemoSeeder
 *
 * It adds 18 months of closed requests (fulfilled or expired) to the demo blood bank, each with the
 * note "[Demo history]". Only request rows are written: no units or stock movements, so stock is not
 * touched and the stock-status figures (which read dispatches) are not affected.
 * Running it again does nothing if the demo history is already there.
 */
class DemandHistoryDemoSeeder extends Seeder
{
    public const NOTE = '[Demo history] Generated sample request.';

    public function run(): void
    {
        $org = Organization::whereHas('user', fn ($q) => $q->where('email', 'bloodbank@bloodlink.demo'))->first();
        $requester = User::where('email', 'requester@bloodlink.demo')->first();

        if (! $org || ! $requester) {
            $this->command?->error('Run DemoSeeder first: the demo blood bank and requester are missing.');

            return;
        }

        if (BloodRequest::where('organization_id', $org->id)->where('notes', self::NOTE)->exists()) {
            $this->command?->info('Demo demand history is already present. Nothing was added.');

            return;
        }

        // Fixed numbers, not random, so the chart looks the same every time it is seeded.
        // Roughly how often each type is requested; O+ is the most common.
        $types = ['O+' => 5, 'A+' => 3, 'B+' => 3, 'AB+' => 1, 'O-' => 1, 'A-' => 1];
        $created = 0;

        for ($monthsAgo = 18; $monthsAgo >= 1; $monthsAgo--) {
            $month = now()->toDisplay()->startOfMonth()->subMonths($monthsAgo);
            // A gentle rise over time with a dip every few months.
            $requestsThisMonth = 4 + intdiv(18 - $monthsAgo, 4) + ($monthsAgo % 5 === 0 ? -2 : 0);

            for ($i = 0; $i < $requestsThisMonth; $i++) {
                $type = array_keys($types)[($monthsAgo + $i) % count($types)];
                $units = 1 + (($monthsAgo + $i) % 3);
                $posted = $month->copy()->addDays(($i * 5) % 26)->setTime(9 + $i % 8, 0);
                $expired = ($monthsAgo + $i) % 6 === 0;

                $request = BloodRequest::create([
                    'requester_id' => $requester->id,
                    'organization_id' => $org->id,
                    'blood_type_needed' => $type,
                    'units_needed' => $units,
                    'hospital_location' => 'Demo General Hospital',
                    'city' => 'Davao City',
                    'notes' => self::NOTE,
                    'status' => $expired ? 'expired' : 'fulfilled',
                    'priority_confirmed' => true,
                    'confirmed_urgency' => ['low', 'medium', 'critical'][$i % 3],
                    'expires_at' => $posted->copy()->addDays(5)->utc(),
                    'dispatched_at' => $expired ? null : $posted->copy()->addDay()->utc(),
                ]);
                $request->forceFill(['created_at' => $posted->copy()->utc(), 'updated_at' => $posted->copy()->utc()])->save();
                $created++;
            }
        }

        $this->command?->info("Added {$created} demo requests (marked \"[Demo history]\") over the last 18 months.");
    }
}
