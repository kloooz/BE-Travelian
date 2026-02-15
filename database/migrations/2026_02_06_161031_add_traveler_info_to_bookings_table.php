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
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('traveler_name')->after('num_seats');
            $table->string('traveler_phone')->after('traveler_name');
            $table->string('traveler_nik', 16)->after('traveler_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['traveler_name', 'traveler_phone', 'traveler_nik']);
        });
    }
};
