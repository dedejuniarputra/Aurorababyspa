<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('start_hour')->default(9);
            $table->unsignedTinyInteger('end_hour')->default(20);
            $table->json('disabled_hours')->nullable();
            $table->unsignedTinyInteger('max_slots_per_time')->default(2);
            $table->timestamps();
        });

        DB::table('booking_schedules')->insert([
            'start_hour' => 9,
            'end_hour' => 20,
            'disabled_hours' => json_encode([]),
            'max_slots_per_time' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_schedules');
    }
};

