<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Three more reminders, each sent once:
 * - users.drive_announcements: whether the member wants to hear about new drives in their city (on by default).
 * - donation_drives.donors_announced_at: when matching donors were told about the new drive.
 * - drive_signups.day_of_reminded_at: when the member got the morning-of reminder (reminded_at is the day before).
 * - blood_requests.closing_warned_at: when the requester was told the request closes after tomorrow's need-by date.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('drive_announcements')->default(true)->after('email_notifications');
        });

        Schema::table('donation_drives', function (Blueprint $table) {
            $table->timestamp('donors_announced_at')->nullable()->after('max_signups');
        });

        Schema::table('drive_signups', function (Blueprint $table) {
            $table->timestamp('day_of_reminded_at')->nullable()->after('reminded_at');
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->timestamp('closing_warned_at')->nullable()->after('donors_alerted_at');
        });
    }

    public function down(): void
    {
        Schema::table('blood_requests', fn (Blueprint $table) => $table->dropColumn('closing_warned_at'));
        Schema::table('drive_signups', fn (Blueprint $table) => $table->dropColumn('day_of_reminded_at'));
        Schema::table('donation_drives', fn (Blueprint $table) => $table->dropColumn('donors_announced_at'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('drive_announcements'));
    }
};
