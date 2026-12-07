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
        Schema::create('vehicle_moments_guides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_moment_id')
                ->constrained('vehicle_moments')
                ->cascadeOnDelete();

            $table->foreignId('guide_id')
                ->constrained('guides')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicle_moments_guides');
    }
};
