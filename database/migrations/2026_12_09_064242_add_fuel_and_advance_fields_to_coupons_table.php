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
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('fuel_type', 20)->nullable()->after('amount');      // diesel / petrol
            $table->decimal('litres', 10, 2)->nullable()->after('fuel_type');
            $table->string('coupon_photo')->nullable()->after('litres');
            $table->boolean('advance_given')->default(false)->after('coupon_photo');
            $table->decimal('advance_amount', 12, 2)->nullable()->after('advance_given');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['fuel_type', 'litres', 'coupon_photo', 'advance_given', 'advance_amount']);
        });
    }
};
