<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Members can sign up for a drive ahead of time. Whether they attended is not stored here:
     * it is read from drive_donations, which staff fill in on the day.
     */
    public function up(): void
    {
        Schema::create('drive_signups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('drive_id')->constrained('donation_drives')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('status', ['signed_up', 'cancelled'])->default('signed_up');
            $table->timestamp('reminded_at')->nullable();
            $table->timestamps();

            $table->unique(['drive_id', 'user_id']);
        });

        Schema::table('donation_drives', function (Blueprint $table) {
            // Null means the drive takes any number of sign-ups.
            $table->unsignedInteger('max_signups')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('donation_drives', function (Blueprint $table) {
            $table->dropColumn('max_signups');
        });

        Schema::dropIfExists('drive_signups');
    }
};
