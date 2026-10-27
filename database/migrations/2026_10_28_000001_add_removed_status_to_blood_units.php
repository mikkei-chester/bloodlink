<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * blood_units.status gains 'removed': a bag taken out of stock by a count correction (missing,
 * damaged, mislabelled), so it is neither shown as expired nor counted as wastage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->enum('status', ['available', 'used', 'expired', 'removed'])->default('available')->change();
        });
    }

    public function down(): void
    {
        // Removed bags were out of stock; the old enum has no better place for them than expired.
        DB::table('blood_units')->where('status', 'removed')->update(['status' => 'expired']);

        Schema::table('blood_units', function (Blueprint $table) {
            $table->enum('status', ['available', 'used', 'expired'])->default('available')->change();
        });
    }
};
