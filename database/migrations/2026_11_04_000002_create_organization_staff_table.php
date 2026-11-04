<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * organization_staff: people who work for an organization under their own login, besides the account that
 * registered it (organizations.user_id, the owner). A user is staff of at most one organization (unique
 * user_id). Removing someone sets removed_at instead of deleting them, so their past actions in the audit
 * log keep their name. Deleting the organization or the user deletes the row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('role', ['manager', 'staff'])->default('staff');
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_staff');
    }
};
