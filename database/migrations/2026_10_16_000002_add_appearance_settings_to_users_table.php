<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Display choices each person makes under Account Settings > Appearance. They change only how the
 * signed-in portals look for that person; the options are listed in App\Support\Appearance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('text_size', ['normal', 'large', 'larger'])->default('normal')->after('avatar_path');
            $table->enum('sidebar_theme', ['dark_crimson', 'crimson', 'charcoal'])->default('dark_crimson')->after('text_size');
            $table->boolean('reduce_motion')->default(false)->after('sidebar_theme');
            $table->boolean('high_contrast')->default(false)->after('reduce_motion');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['text_size', 'sidebar_theme', 'reduce_motion', 'high_contrast']);
        });
    }
};
