<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Requesters no longer choose an urgency; the blood bank sets the priority (confirmed_urgency)
 * when it reviews the request. The column stays for past requests and may be dropped later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blood_requests', function (Blueprint $table) {
            $table->enum('urgency', ['low', 'medium', 'critical'])->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('blood_requests')->whereNull('urgency')->update(['urgency' => 'medium']);

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->enum('urgency', ['low', 'medium', 'critical'])->nullable(false)->change();
        });
    }
};
