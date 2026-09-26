<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('org_name');
            $table->string('representative')->nullable()->after('phone');
            $table->string('position')->nullable()->after('representative');
            $table->text('description')->nullable()->after('position');
            $table->boolean('has_blood_storage')->default(false)->after('description');
            $table->string('facility_name')->nullable()->after('has_blood_storage');
            $table->string('facility_address')->nullable()->after('facility_name');
            $table->string('facility_type')->nullable()->after('facility_address');
            $table->string('facility_contact')->nullable()->after('facility_type');
            $table->string('facility_person')->nullable()->after('facility_contact');
        });
    }

    public function down(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn(['phone', 'representative', 'position', 'description', 'has_blood_storage', 'facility_name', 'facility_address', 'facility_type', 'facility_contact', 'facility_person']);
        });
    }
};