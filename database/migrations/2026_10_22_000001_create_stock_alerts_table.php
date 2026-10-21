<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * stock_alerts: each time a blood type at an organization falls to low, critical or out of stock
 * (App\Support\StockStatus), opened automatically after a stock change and resolved when the type is
 * back to normal. At most one open alert per organization and blood type (kept by App\Support\StockAlerts).
 * The organization is deleted with its alerts (cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->enum('blood_type', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);
            $table->enum('status', ['low', 'critical', 'out_of_stock']);
            $table->unsignedInteger('units_on_hand');
            $table->decimal('days_of_supply', 6, 1)->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'blood_type', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
    }
};
