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
        Schema::create('incident_movement_media', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('incident_booking_id');

            $table->enum('media_type', ['image', 'video']);

            $table->string('media_path');

            $table->string('original_name')->nullable();

            $table->unsignedBigInteger('file_size')->nullable();

            $table->string('mime_type')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incident_movement_media');
    }
};
