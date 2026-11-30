<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A requester can withdraw an open request they no longer need ("cancelled"). It is not
     * "expired": nobody missed it, so it does not count against a blood bank or as demand.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE blood_requests MODIFY status ENUM('open','awaiting_stock','fulfilled','expired','cancelled') DEFAULT 'open'");
    }

    public function down(): void
    {
        DB::table('blood_requests')->where('status', 'cancelled')->update(['status' => 'expired']);

        DB::statement("ALTER TABLE blood_requests MODIFY status ENUM('open','awaiting_stock','fulfilled','expired') DEFAULT 'open'");
    }
};
