<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deleting a user (or an organization) used to cascade away audit entries,
     * blood requests and donations. Keep those rows and null the reference instead.
     */
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('admin_id')->nullable()->change();
            $table->foreign('admin_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropForeign(['requester_id']);
            $table->dropForeign(['organization_id']);
        });
        Schema::table('blood_requests', function (Blueprint $table) {
            $table->unsignedBigInteger('requester_id')->nullable()->change();
            $table->unsignedBigInteger('organization_id')->nullable()->change();
            $table->foreign('requester_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('organization_id')->references('id')->on('organizations')->nullOnDelete();
        });

        Schema::table('donations', function (Blueprint $table) {
            $table->dropForeign(['donor_id']);
        });
        Schema::table('donations', function (Blueprint $table) {
            $table->unsignedBigInteger('donor_id')->nullable()->change();
            $table->foreign('donor_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    /**
     * Restores the cascading foreign keys. The columns stay nullable, because rows
     * whose user has since been deleted would otherwise block the change.
     */
    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropForeign(['donor_id']);
            $table->foreign('donor_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropForeign(['requester_id']);
            $table->dropForeign(['organization_id']);
            $table->foreign('requester_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('organization_id')->references('id')->on('organizations')->cascadeOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->foreign('admin_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
