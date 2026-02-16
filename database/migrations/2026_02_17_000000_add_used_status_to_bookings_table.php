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
        // Modify the status column to include 'USED'
        // Using raw SQL because Schema builder doesn't support modifying ENUM values easily across drivers
        // Assuming MySQL here based on user environment
        DB::statement("ALTER TABLE bookings MODIFY COLUMN status ENUM('PENDING', 'PAID', 'CANCELLED', 'USED') NOT NULL DEFAULT 'PENDING'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values
        // Note: This might fail if there are records with 'USED' status.
        // For safety, we can update them to 'PAID' or just leave the enum expanded in a real reversing scenario or handle it carefully.
        // Here we just revert the definition.
        DB::statement("ALTER TABLE bookings MODIFY COLUMN status ENUM('PENDING', 'PAID', 'CANCELLED') NOT NULL DEFAULT 'PENDING'");
    }
};
