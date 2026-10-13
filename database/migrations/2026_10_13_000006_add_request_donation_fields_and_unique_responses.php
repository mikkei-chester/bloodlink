<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Donations made for a blood request record what was given;
     * a donor can respond to a request only once.
     */
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])->nullable()->after('blood_request_id');
            $table->unsignedInteger('units')->default(1)->after('blood_type');
        });

        Schema::table('responses', function (Blueprint $table) {
            $table->unique(['blood_request_id', 'donor_id']);
        });
    }

    public function down(): void
    {
        Schema::table('responses', function (Blueprint $table) {
            // Keep an index for the blood_request_id foreign key before dropping the unique one.
            $table->index('blood_request_id');
            $table->dropUnique(['blood_request_id', 'donor_id']);
        });

        Schema::table('donations', function (Blueprint $table) {
            $table->dropColumn(['blood_type', 'units']);
        });
    }
};
