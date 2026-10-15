<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alerting donors, email notifications and drive check-in:
 * - users.email_notifications: whether notifications are also emailed (on by default).
 * - users.checkin_code: the random code in a member's check-in QR code; made the first time it is shown.
 * - blood_requests.donors_alerted_at: when matching donors were told about the request, so it happens once.
 * - donor_calls: each time an organization calls donors for a blood type it is short of.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_notifications')->default(true)->after('high_contrast');
            $table->string('checkin_code', 16)->nullable()->unique()->after('email_notifications');
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->timestamp('donors_alerted_at')->nullable()->after('dispatched_by');
        });

        Schema::create('donor_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // who sent it
            $table->unsignedInteger('recipients')->default(0);
            $table->timestamps();

            $table->index(['organization_id', 'blood_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_calls');

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropColumn('donors_alerted_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['checkin_code']);
            $table->dropColumn(['email_notifications', 'checkin_code']);
        });
    }
};
