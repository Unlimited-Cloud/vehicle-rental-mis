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
        Schema::create('incident_movements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('booking_id');

            $table->longText('incident_details')->nullable();

            $table->string('police_report_image')->nullable();

            $table->string('incident_location')->nullable();

            $table->dateTime('incident_date')->nullable();

            $table->string('police_station')->nullable();

            $table->string('report_number')->nullable();

            $table->text('remarks')->nullable();

            $table->unsignedBigInteger('reported_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_movements');
    }
};
