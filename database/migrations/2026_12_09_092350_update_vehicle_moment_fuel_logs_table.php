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
        Schema::table('vehicle_moment_fuel_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('petrol_pump_id')->nullable()->after('odometer_after_image');
            $table->string('fuel_meter_before_image')->nullable()->after('petrol_pump_id');
            $table->string('fuel_meter_after_image')->nullable()->after('fuel_meter_before_image');
            // Make existing fields nullable
            $table->unsignedBigInteger('vehicle_moment_id')->nullable()->change();
            // Fuel type nullable with default diesel
            $table->string('fuel_type')->nullable()->default('diesel')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_moment_fuel_logs', function (Blueprint $table) {
            $table->dropColumn(['petrol_pump_id', 'fuel_meter_before_image', 'fuel_meter_after_image']);
            $table->unsignedBigInteger('vehicle_moment_id')->nullable(false)->change();
            $table->string('fuel_type')->nullable(false)->default('diesel')->change();
        });
    }
};
