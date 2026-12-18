<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->string('quotation_no', 20)->nullable()->unique();

            $t->unsignedBigInteger('customer_id')->index();
            $t->string('passenger')->nullable();
            $t->string('file_no')->nullable();
            $t->unsignedBigInteger('vehicle_id')->nullable();
            $t->unsignedBigInteger('driver_id')->nullable();
            $t->unsignedBigInteger('helper_id')->nullable();
            $t->text('signage_information')->nullable();

            $t->string('from_destination')->nullable();
            $t->string('to_destination')->nullable();
            $t->unsignedInteger('no_of_people')->nullable();

            $t->date('start_date');
            $t->string('start_time', 8);
            $t->date('end_date');
            $t->string('end_time', 8)->nullable();

            $t->string('status', 20)->default('draft'); // draft, sent, rejected, converted

            // pricing (always static for now)
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('discount_type', 12)->default('amount'); // amount|percentage
            $t->decimal('discount', 12, 2)->default(0);
            $t->boolean('vat')->default(false);
            $t->decimal('vat_amount', 12, 2)->default(0);
            $t->decimal('total_amount', 12, 2)->default(0);

            // payment
            $t->decimal('paid_amount', 12, 2)->default(0);
            $t->string('payment_method', 20)->nullable();
            $t->unsignedTinyInteger('payment_status')->default(0); // 0 pending, 1 paid, 2 partial
            $t->date('payment_date')->nullable();
            $t->text('payment_note')->nullable();
            $t->decimal('remaining_balance', 12, 2)->default(0);

            $t->text('notes')->nullable();

            $t->unsignedBigInteger('converted_booking_id')->nullable();
            $t->timestamp('converted_at')->nullable();

            $t->unsignedBigInteger('created_by')->nullable();
            $t->unsignedBigInteger('deleted_by')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
