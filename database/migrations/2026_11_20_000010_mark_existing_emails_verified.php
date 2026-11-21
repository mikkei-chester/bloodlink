<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Email confirmation was switched on on 2026-11-20. Accounts made before then never got a link, so
 * they count as confirmed rather than being locked out of posting requests, offering help, drive
 * sign-ups and donor cards. New accounts, and anyone who changes their email, confirm by link.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update([
            'email_verified_at' => DB::raw('COALESCE(created_at, NOW())'),
        ]);
    }

    public function down(): void
    {
        // Which accounts were confirmed by this migration rather than by a link is not recorded,
        // so nothing is undone.
    }
};
