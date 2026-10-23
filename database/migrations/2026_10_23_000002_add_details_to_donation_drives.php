<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Details donors need before going to a drive, all optional:
 * - donation_drives.address: the venue's street address (city stays required).
 * - donation_drives.contact_name / contact_phone: who to ask about this drive, when it is not the
 *   organization's main number.
 * - donation_drives.donor_notes: the organizer's own instructions, shown under the standard eligibility list.
 * - drive_blood_types: the blood types the drive is asking for, one row per drive and type (rather than a
 *   list in one column, to keep the table in 3NF). Deleted with the drive (cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donation_drives', function (Blueprint $table) {
            $table->string('address')->nullable()->after('city');
            $table->string('contact_name', 120)->nullable()->after('address');
            $table->string('contact_phone', 30)->nullable()->after('contact_name');
            $table->text('donor_notes')->nullable()->after('description');
        });

        Schema::create('drive_blood_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_id')->constrained('donation_drives')->cascadeOnDelete();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->unique(['drive_id', 'blood_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drive_blood_types');

        Schema::table('donation_drives', function (Blueprint $table) {
            $table->dropColumn(['address', 'contact_name', 'contact_phone', 'donor_notes']);
        });
    }
};
