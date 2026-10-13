<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for columns filtered on dashboards, lists and the sidebar badges.
     */
    public function up(): void
    {
        Schema::table('blood_requests', function (Blueprint $table) {
            $table->index(['organization_id', 'status', 'priority_confirmed']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->index('verification_status');
        });

        Schema::table('donation_drives', function (Blueprint $table) {
            $table->index(['organization_id', 'date']);
            $table->index(['status', 'date']);
        });
    }

    public function down(): void
    {
        Schema::table('donation_drives', function (Blueprint $table) {
            // Keep an index for the organization_id foreign key before dropping the composite one.
            $table->index('organization_id');
            $table->dropIndex(['organization_id', 'date']);
            $table->dropIndex(['status', 'date']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropIndex(['verification_status']);
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->index('organization_id');
            $table->dropIndex(['organization_id', 'status', 'priority_confirmed']);
        });
    }
};
