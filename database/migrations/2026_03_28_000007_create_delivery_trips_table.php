<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->foreignId('driver_id')->constrained('drivers')->onDelete('cascade');
            
            $table->string('trip_number')->comment('Auto-generated trip number');
            $table->date('trip_date');
            $table->enum('trip_type', ['delivery', 'pickup', 'transfer', 'other'])->default('delivery');
            
            // Origin and Destination
            $table->string('origin_address')->nullable();
            $table->string('destination_address')->nullable();
            
            // Timing
            $table->datetime('scheduled_start')->nullable();
            $table->datetime('scheduled_end')->nullable();
            $table->datetime('actual_start')->nullable();
            $table->datetime('actual_end')->nullable();
            
            // Odometer
            $table->decimal('start_odometer', 12, 2)->nullable();
            $table->decimal('end_odometer', 12, 2)->nullable();
            $table->decimal('distance_km', 10, 2)->nullable()->comment('Calculated from odometer');
            
            // Status
            $table->enum('status', ['scheduled', 'in_transit', 'completed', 'cancelled'])->default('scheduled');
            
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->unique(['company_id', 'trip_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_trips');
    }
};
