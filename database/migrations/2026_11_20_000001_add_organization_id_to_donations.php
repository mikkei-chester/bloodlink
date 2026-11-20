<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The organization that took the donation. A donation made for a blood request already reaches it
     * through the request; one recorded through Record intake (a registered member giving blood at the
     * facility) has no request, so without this column the donor's history could not say where they gave.
     * Null for older rows and when the organization is deleted (the donation stays in the donor's history).
     */
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('blood_request_id')
                ->constrained('organizations')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('organization_id');
        });
    }
};
