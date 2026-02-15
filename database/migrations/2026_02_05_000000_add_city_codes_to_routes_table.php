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
        Schema::table('routes', function (Blueprint $table) {
            $table->char('origin_city_code', 4)->nullable()->after('origin_name');
            $table->char('destination_city_code', 4)->nullable()->after('destination_name');
            
            // Adding indexes for search performance
            $table->index(['origin_city_code', 'destination_city_code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('routes', function (Blueprint $table) {
            $table->dropColumn(['origin_city_code', 'destination_city_code']);
        });
    }
};
