<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An administrator can suspend an approved organization or a member account, and reinstate it later.
 *
 * Organizations: `suspended` joins the verification statuses, so every place that already means
 * "approved organizations only" (listings, request routing, donor alerts, nearby facilities, the
 * portal middleware) leaves a suspended one out without being touched. The reason, the time and the
 * administrator are kept beside it.
 *
 * Members: a plain timestamp on the account. Signing in is refused and open sessions end.
 *
 * Nothing is deleted by suspending; reinstating puts everything back as it was.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE organizations MODIFY verification_status ENUM('pending','approved','rejected','suspended') NOT NULL DEFAULT 'pending'");

        Schema::table('organizations', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('rejection_note');
            $table->text('suspension_reason')->nullable()->after('suspended_at');
            $table->foreignId('suspended_by')->nullable()->after('suspension_reason')->constrained('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();
            $table->foreignId('suspended_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });

        // A suspended organization was approved before it was suspended.
        DB::table('organizations')->where('verification_status', 'suspended')->update(['verification_status' => 'approved']);
        DB::statement("ALTER TABLE organizations MODIFY verification_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'");
    }
};
