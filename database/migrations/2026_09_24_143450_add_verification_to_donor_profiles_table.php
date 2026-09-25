<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->string('verification_status', 20)->default('pending')->after('user_id');
            $table->string('id_document_path')->nullable()->after('verification_status');
            $table->timestamp('verified_at')->nullable()->after('id_document_path');
            $table->foreignId('verified_by')->nullable()->after('verified_at')
                  ->constrained('users')->nullOnDelete();
            $table->text('rejection_note')->nullable()->after('verified_by');

            $table->index('verification_status');
        });
    }

    public function down(): void
    {
        Schema::table('donor_profiles', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropIndex(['verification_status']);
            $table->dropColumn([
                'verification_status',
                'id_document_path',
                'verified_at',
                'verified_by',
                'rejection_note',
            ]);
        });
    }
};  