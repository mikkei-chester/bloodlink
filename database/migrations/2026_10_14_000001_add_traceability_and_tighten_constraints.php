<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - blood_units records where each unit came from and which request it was issued to.
     * - stock_movements links to the request or drive it concerns, and its type is an enum.
     * - blood_requests.status can no longer be null; dispatch time and staff are recorded.
     * - responses are kept when a donor's account is deleted (matching requests and donations).
     * - new users default to the requester role (a donor is anyone with a donor profile).
     */
    public function up(): void
    {
        Schema::table('blood_units', function (Blueprint $table) {
            $table->foreignId('drive_donation_id')->nullable()->after('donor_id')->constrained('drive_donations')->nullOnDelete();
            $table->foreignId('donation_id')->nullable()->after('drive_donation_id')->constrained('donations')->nullOnDelete();
            $table->foreignId('dispatched_request_id')->nullable()->after('donation_id')->constrained('blood_requests')->nullOnDelete();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->enum('type', ['INTAKE', 'DISPATCH', 'DISCARD', 'ADJUST'])->change();
            $table->foreignId('blood_request_id')->nullable()->after('user_id')->constrained('blood_requests')->nullOnDelete();
            $table->foreignId('drive_id')->nullable()->after('blood_request_id')->constrained('donation_drives')->nullOnDelete();
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->enum('status', ['open', 'awaiting_stock', 'fulfilled', 'expired'])->default('open')->nullable(false)->change();
            $table->timestamp('dispatched_at')->nullable()->after('status');
            $table->foreignId('dispatched_by')->nullable()->after('dispatched_at')->constrained('users')->nullOnDelete();
        });

        Schema::table('responses', function (Blueprint $table) {
            $table->dropForeign(['donor_id']);
        });
        Schema::table('responses', function (Blueprint $table) {
            $table->unsignedBigInteger('donor_id')->nullable()->change();
            $table->foreign('donor_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['donor', 'requester', 'admin'])->default('requester')->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['donor', 'requester', 'admin'])->default('donor')->change();
        });

        // The column stays nullable: responses whose donor was deleted would block NOT NULL.
        Schema::table('responses', function (Blueprint $table) {
            $table->dropForeign(['donor_id']);
            $table->foreign('donor_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispatched_by');
            $table->dropColumn('dispatched_at');
            $table->enum('status', ['open', 'awaiting_stock', 'fulfilled', 'expired'])->default('open')->nullable()->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('drive_id');
            $table->dropConstrainedForeignId('blood_request_id');
            $table->string('type')->change();
        });

        Schema::table('blood_units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dispatched_request_id');
            $table->dropConstrainedForeignId('donation_id');
            $table->dropConstrainedForeignId('drive_donation_id');
        });
    }
};
