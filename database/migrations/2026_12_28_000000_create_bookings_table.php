<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('booking_code', 32)->unique();
            $table->json('treatments');
            $table->date('visit_date');
            $table->string('visit_time', 10);
            $table->text('notes');
            $table->string('voucher_code', 50)->nullable();
            $table->unsignedTinyInteger('discount_percent')->default(0);
            $table->unsignedInteger('subtotal_amount');
            $table->unsignedInteger('discount_amount')->default(0);
            $table->unsignedInteger('tax_amount')->default(0);
            $table->unsignedInteger('total_amount');
            $table->string('payment_type', 20);
            $table->string('payment_method', 20);
            $table->unsignedInteger('paid_amount');
            $table->unsignedInteger('remaining_amount')->default(0);
            $table->string('status', 30)->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};

