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
            $table->unsignedBigInteger('vehicle_id')->nullable()->after('vehicle_moment_id');
            $table->unsignedBigInteger('driver_id')->nullable()->after('vehicle_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicle_moment_fuel_logs', function (Blueprint $table) {
            $table->dropColumn(['vehicle_id', 'driver_id']);
        });
    }
};
