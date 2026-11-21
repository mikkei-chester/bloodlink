<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Monthly totals of bags requested per blood type, loaded with `php artisan bloodlink:import-demand` from
 * an organization's own records (the same shape `bloodlink:export-demand` writes). Totals only: no names,
 * no request rows, no outcome. The demand forecast uses them for months in which the organization has no
 * requests of its own in BloodLink, and always names the source.
 *
 * cascadeOnDelete: the totals belong to the organization and go with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_history_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->date('month'); // the first day of the month
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->unsignedInteger('bags');
            $table->string('source'); // where the figures came from, shown next to the chart
            $table->timestamps();

            $table->unique(['organization_id', 'month', 'blood_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demand_history_imports');
    }
};
