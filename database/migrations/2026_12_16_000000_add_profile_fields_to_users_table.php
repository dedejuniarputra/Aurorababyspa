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
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar')->nullable()->after('google_id');
            $table->string('phone', 25)->nullable()->after('avatar');
            $table->text('address')->nullable()->after('phone');
            $table->string('child_name')->nullable()->after('address');
            $table->date('child_birth_date')->nullable()->after('child_name');
            $table->string('child_gender', 15)->nullable()->after('child_birth_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'avatar',
                'phone',
                'address',
                'child_name',
                'child_birth_date',
                'child_gender',
            ]);
        });
    }
};

