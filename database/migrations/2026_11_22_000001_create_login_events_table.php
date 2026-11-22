<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * login_events: one row per sign-in attempt, so an account owner, an organization manager and an
 * administrator can see who signed in, when, from what kind of device, and who failed.
 *
 * - result: success | failed (wrong password) | locked (stopped by the sign-in limit) | removed_staff
 *   (right password, but the organization had removed the account).
 * - user_id: the account the attempt was for. Deleting the account deletes its history (cascade);
 *   an attempt for an email that has no account keeps user_id null and the address in
 *   email_attempted (only then, so a known account's attempts never repeat its email).
 * - tab: the portal tab the person chose on the form; portal: the portal the account really belongs to
 *   (success only). They differ when someone signs in on the wrong tab.
 * - device is a short label ("Chrome on Windows"), not the browser's full user-agent string.
 * - new_device: this account had earlier successful sign-ins, none from this device label.
 * Rows older than security.login_history_days are deleted by App\Support\LoginHistory.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('email_attempted')->nullable();
            $table->string('result', 20);
            $table->string('tab', 20)->nullable();
            $table->string('portal', 20)->nullable();
            $table->string('device', 120)->nullable();
            $table->string('ip', 45)->nullable();
            $table->boolean('new_device')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['result', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_events');
    }
};
