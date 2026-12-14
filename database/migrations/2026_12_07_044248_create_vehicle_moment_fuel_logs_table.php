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
        Schema::create('vehicle_moment_fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_moment_id')
                ->constrained('vehicle_moments')
                ->cascadeOnDelete();

            $table->dateTime('logged_at');
            $table->string('fuel_type', 20); // ev | diesel | petrol

            // Diesel / Petrol
            $table->decimal('litres', 10, 2)->nullable();
            $table->decimal('rate_per_litre', 10, 2)->nullable();
            $table->string('bill_image')->nullable();
            $table->string('coupon_image')->nullable();
            $table->decimal('fuel_amount', 12, 2)->nullable();

            $table->decimal('odometer_before', 12, 2)->nullable();
            $table->string('odometer_before_image')->nullable();
            $table->decimal('odometer_after', 12, 2)->nullable();
            $table->string('odometer_after_image')->nullable();
            $table->decimal('pump_meter_before', 12, 2)->nullable();
            $table->string('pump_meter_before_image')->nullable();
            $table->decimal('pump_meter_after', 12, 2)->nullable();
            $table->string('pump_meter_after_image')->nullable();

            // EV
            $table->decimal('charging_kwh', 10, 2)->nullable();
            $table->decimal('charging_amount', 12, 2)->nullable();
            $table->string('charging_station')->nullable();
            $table->string('charging_receipt_image')->nullable();

            // Additional expenses
            $table->decimal('parking_amount', 12, 2)->nullable();
            $table->string('parking_ticket_image')->nullable();
            $table->decimal('other_amount', 12, 2)->nullable();
            $table->string('other_remarks')->nullable();

            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_moment_fuel_logs');
    }
};
