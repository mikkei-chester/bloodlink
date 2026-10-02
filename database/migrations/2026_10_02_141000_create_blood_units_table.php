<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->enum('source', ['drive', 'walk_in', 'transfer'])->default('walk_in');
            $table->foreignId('donor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('expires_at');
            $table->enum('status', ['available', 'used', 'expired'])->default('available');
            $table->timestamps();

            $table->index(['organization_id', 'blood_type', 'status']);
            $table->index(['organization_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_units');
    }
};
