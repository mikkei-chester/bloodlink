<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * donor_profiles.eligibility_reminded_at: when the donor was last told they can donate again
 * (bloodlink:eligibility-reminders). A reminder older than the last donation means the donor has given
 * since, so the next time they become eligible they are told again; otherwise they are told once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->timestamp('eligibility_reminded_at')->nullable()->after('last_donation_date');
        });
    }

    public function down(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->dropColumn('eligibility_reminded_at');
        });
    }
};
