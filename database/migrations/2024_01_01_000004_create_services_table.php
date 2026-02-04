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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            // $table->foreignId('seller_id')->constrained()->onDelete('cascade');
            $table->string('service_name');
            $table->enum('vehicle_type', ['TRAIN', 'FLIGHT', 'SHUTTLE_CAR', 'BUS']);
            $table->enum('route_type', ['FIXED', 'DYNAMIC']);
            $table->decimal('base_price', 10, 2);
            $table->decimal('price_per_km', 10, 2)->nullable();
            $table->decimal('minimum_km', 8, 2)->nullable();
            $table->integer('default_seat')->default(40);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
