<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
            $table->dropColumn('organization_id');
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->foreignId('organization_id')->after('requester_id')->constrained('organizations')->cascadeOnDelete();
            $table->string('document_path')->nullable()->after('notes');
            $table->boolean('priority_confirmed')->default(false)->after('document_path');
            $table->enum('confirmed_urgency', ['low', 'medium', 'critical'])->nullable()->after('priority_confirmed');
        });

        // Widen the status enum to include the new escalation state
        DB::statement("ALTER TABLE blood_requests MODIFY status ENUM('open','awaiting_stock','fulfilled','expired') DEFAULT 'open'");
    }

    
    /**
    * Reverse the migrations.
    */
    public function down(): void
    {
        Schema::table('blood_requests', function (Blueprint $table) {
            $table->dropForeign(['organization_id']);
            $table->dropColumn(['organization_id', 'document_path', 'priority_confirmed', 'confirmed_urgency']);
        });

        Schema::table('blood_requests', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('requester_id')->constrained('organizations')->nullOnDelete();
        });

        DB::statement("ALTER TABLE blood_requests MODIFY status ENUM('open','fulfilled','expired') DEFAULT 'open'");
    }    
    
    
};
