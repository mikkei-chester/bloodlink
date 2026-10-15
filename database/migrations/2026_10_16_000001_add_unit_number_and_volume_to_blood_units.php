<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One unit is one bag of whole blood. Each bag gets a number that traces it from intake to the
 * request it was issued to (BL-{organization}-{year}-{sequence}, numbered per organization and
 * year), and the volume it holds. Existing bags are numbered in the order they were recorded (by id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->string('unit_number', 32)->nullable()->after('id');
            $table->unsignedSmallInteger('volume_ml')->default(450)->after('blood_type');
        });

        $timezone = config('app.display_timezone', 'Asia/Manila');
        $next = [];

        DB::table('blood_units')->whereNull('unit_number')
            ->select('id', 'organization_id', 'created_at')
            ->chunkById(500, function ($units) use (&$next, $timezone) {
                foreach ($units as $unit) {
                    $year = Carbon::parse($unit->created_at ?? now(), 'UTC')->tz($timezone)->format('Y');
                    $prefix = "BL-{$unit->organization_id}-{$year}-";
                    $next[$prefix] = ($next[$prefix] ?? 0) + 1;

                    DB::table('blood_units')->where('id', $unit->id)
                        ->update(['unit_number' => $prefix.str_pad((string) $next[$prefix], 6, '0', STR_PAD_LEFT)]);
                }
            });

        Schema::table('blood_units', function (Blueprint $table) {
            $table->string('unit_number', 32)->nullable(false)->change();
            $table->unique('unit_number');
        });
    }

    public function down(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->dropUnique(['unit_number']);
            $table->dropColumn(['unit_number', 'volume_ml']);
        });
    }
};
