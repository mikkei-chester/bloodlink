<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Stock logged before drive donations created unit records exists only in the
     * blood_stock counter. Create the missing unit records so the ledger matches it.
     *
     * The real collection dates are unknown, so backfilled units are given 42 days
     * from the day this migration runs.
     */
    public function up(): void
    {
        $now = now();

        foreach (DB::table('blood_stock')->get() as $stock) {
            $units = DB::table('blood_units')
                ->where('organization_id', $stock->organization_id)
                ->where('blood_type', $stock->blood_type)
                ->where('status', 'available')
                ->count();

            $missing = $stock->units_available - $units;

            if ($missing <= 0) {
                continue;
            }

            DB::table('blood_units')->insert(array_fill(0, $missing, [
                'organization_id' => $stock->organization_id,
                'blood_type' => $stock->blood_type,
                'source' => 'drive',
                'donor_id' => null,
                'expires_at' => $now->copy()->addDays(42)->toDateString(),
                'status' => 'available',
                'created_at' => $now,
                'updated_at' => $now,
            ]));

            DB::table('stock_movements')->insert([
                'organization_id' => $stock->organization_id,
                'blood_type' => $stock->blood_type,
                'type' => 'ADJUST',
                'change' => 0,
                'user_id' => null,
                'reference' => "ledger backfill: {$missing} unit record(s) created to match the counter",
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Not reversed: the backfilled units cannot be told apart from later drive intake.
     */
    public function down(): void
    {
        //
    }
};
