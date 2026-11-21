<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per run of `php artisan bloodlink:simulate`, and the marker that lets the simulated world be
 * told apart from real data and removed again: simulated accounts and the audit entries written during
 * the run carry the run's id. Everything else the simulation creates hangs off those accounts and the
 * simulated organization (blood units, movements, drives, requests), so it needs no marker of its own.
 *
 * nullOnDelete everywhere: deleting a run row never deletes an account or an audit entry by itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simulation_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('seed');
            $table->unsignedSmallInteger('days');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 16)->default('running'); // running | completed
            $table->json('summary')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('simulation_run_id')->nullable()->constrained('simulation_runs')->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->foreignId('simulation_run_id')->nullable()->constrained('simulation_runs')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('simulation_run_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('simulation_run_id');
        });

        Schema::dropIfExists('simulation_runs');
    }
};
