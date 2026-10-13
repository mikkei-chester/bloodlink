<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One donor profile and one organization per user; one donation per donor per drive.
     */
    public function up(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->unique('user_id');
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->unique('user_id');
        });

        Schema::table('drive_donations', function (Blueprint $table) {
            $table->unique(['drive_id', 'donor_id']);
        });
    }

    public function down(): void
    {
        // The foreign keys need an index on these columns, so add a plain one before dropping the unique one.
        Schema::table('drive_donations', function (Blueprint $table) {
            $table->index('drive_id');
            $table->dropUnique(['drive_id', 'donor_id']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->index('user_id');
            $table->dropUnique(['user_id']);
        });

        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->index('user_id');
            $table->dropUnique(['user_id']);
        });
    }
};
