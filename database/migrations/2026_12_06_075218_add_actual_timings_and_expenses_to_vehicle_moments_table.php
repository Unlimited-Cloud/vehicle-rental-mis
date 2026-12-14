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
        Schema::table('vehicle_moments', function (Blueprint $table) {
            $table->dateTime('depot_departure_actual_datetime')->nullable();
            $table->dateTime('pickup_arrival_actual_datetime')->nullable();
            $table->dateTime('dropoff_actual_datetime')->nullable();
            // Additional Details
            $table->text('expense_remarks')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_moments', function (Blueprint $table) {
            $table->dropColumn('depot_departure_actual_datetime');
            $table->dropColumn('pickup_arrival_actual_datetime');
            $table->dropColumn('dropoff_actual_datetime');
            $table->dropColumn('expense_remarks');
        });
    }
};
