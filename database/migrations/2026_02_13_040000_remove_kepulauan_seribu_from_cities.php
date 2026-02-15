<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Delete Kepulauan Seribu from the cities table
        DB::table('cities')
            ->where('name', 'LIKE', '%KEPULAUAN SERIBU%')
            ->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No easy way to undo unless we know the exact data, 
        // but typically this isn't needed for this data refinement.
    }
};
