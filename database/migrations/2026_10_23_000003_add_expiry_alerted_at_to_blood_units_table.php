<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * blood_units.expiry_alerted_at: when the organization was told this bag expires soon
 * (bloodlink:expiring-alerts), so each bag is mentioned once rather than every day it is in the window.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->timestamp('expiry_alerted_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->dropColumn('expiry_alerted_at');
        });
    }
};
