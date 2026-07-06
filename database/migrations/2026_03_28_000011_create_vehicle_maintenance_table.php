<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_maintenance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            
            $table->enum('maintenance_type', ['scheduled', 'breakdown', 'accident', 'inspection'])->default('scheduled');
            $table->string('title')->comment('Brief title like "Oil Change", "Brake Repair"');
            $table->text('description')->nullable();
            
            $table->date('maintenance_date');
            $table->date('completion_date')->nullable();
            
            // Scheduling
            $table->date('next_maintenance_date')->nullable();
            $table->decimal('next_maintenance_km', 12, 2)->nullable();
            $table->decimal('odometer_at_maintenance', 12, 2)->nullable();
            
            // Cost
            $table->decimal('labor_cost', 12, 2)->nullable();
            $table->decimal('parts_cost', 12, 2)->nullable();
            $table->decimal('total_cost', 12, 2)->nullable();
            
            $table->string('vendor_name')->nullable();
            $table->string('invoice_number')->nullable();
            
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            
            // Link to vehicle expense
            $table->foreignId('vehicle_expense_id')->nullable()->constrained('vehicle_expenses')->onDelete('set null');
            
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_maintenance');
    }
};
