<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * audit_logs.by_system: the entry was made by BloodLink itself (scheduled jobs, the queue, the command
 * line) rather than by a signed-in person. Without it, an automatic entry and an entry whose author was
 * later deleted both have admin_id null and looked the same ("Deleted account"). Older rows stay false,
 * since there is no way to tell them apart now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->boolean('by_system')->default(false)->after('admin_id');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('by_system');
        });
    }
};
