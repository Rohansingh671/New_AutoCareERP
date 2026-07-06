<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->onDelete('set null');
            
            $table->date('log_date');
            
            // Odometer
            $table->decimal('start_odometer', 12, 2)->nullable();
            $table->decimal('end_odometer', 12, 2)->nullable();
            $table->decimal('total_km', 10, 2)->nullable()->comment('Calculated or manual');
            
            // Fuel
            $table->decimal('fuel_added_liters', 10, 2)->nullable();
            $table->decimal('fuel_cost', 12, 2)->nullable();
            
            // Trip count
            $table->integer('trips_count')->default(0);
            
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // One log per vehicle per day
            $table->unique(['vehicle_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_logs');
    }
};
