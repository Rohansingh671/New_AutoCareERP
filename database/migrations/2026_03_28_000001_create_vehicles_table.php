<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            
            // Basic Information
            $table->string('vehicle_number')->comment('Registration plate number');
            $table->string('vehicle_name')->nullable()->comment('Friendly name like "Bus 1", "Delivery Van A"');
            $table->enum('vehicle_type', ['bus', 'truck', 'van', 'car', 'motorcycle', 'auto', 'other'])->default('other');
            $table->enum('vehicle_category', ['employee_transport', 'goods_delivery', 'both'])->default('goods_delivery');
            
            // Specifications
            $table->string('make')->nullable()->comment('Manufacturer e.g. Tata, Mahindra');
            $table->string('model')->nullable();
            $table->year('year')->nullable()->comment('Manufacturing year');
            $table->integer('seating_capacity')->nullable()->comment('For buses/passenger vehicles');
            $table->decimal('load_capacity_kg', 10, 2)->nullable()->comment('For goods vehicles');
            $table->enum('fuel_type', ['petrol', 'diesel', 'electric', 'cng', 'hybrid', 'other'])->default('diesel');
            
            // Purchase & Financial
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 15, 2)->nullable();
            
            // Documents
            $table->string('insurance_number')->nullable();
            $table->date('insurance_expiry')->nullable();
            $table->date('fitness_expiry')->nullable();
            $table->date('permit_expiry')->nullable();
            $table->string('chassis_number')->nullable();
            $table->string('engine_number')->nullable();
            
            // Current Status
            $table->decimal('current_odometer', 12, 2)->default(0)->comment('Current odometer reading in km');
            $table->enum('status', ['active', 'maintenance', 'inactive', 'sold'])->default('active');
            
            // Default Driver Assignment
            $table->foreignId('assigned_driver_id')->nullable()->comment('Default driver for this vehicle');
            
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Unique vehicle number per company
            $table->unique(['company_id', 'vehicle_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
