<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->foreignId('vehicle_id')->constrained('vehicles')->onDelete('cascade');
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->onDelete('set null');
            
            $table->enum('expense_type', ['fuel', 'maintenance', 'repair', 'insurance', 'permit', 'toll', 'parking', 'fine', 'other'])->default('fuel');
            
            $table->date('expense_date');
            $table->decimal('amount', 12, 2);
            
            $table->decimal('odometer_at_expense', 12, 2)->nullable();
            
            // For fuel expenses
            $table->decimal('fuel_liters', 10, 2)->nullable();
            $table->decimal('fuel_rate_per_liter', 10, 2)->nullable();
            
            $table->string('vendor_name')->nullable();
            $table->string('receipt_number')->nullable();
            $table->text('description')->nullable();
            
            // Link to main expenses table for accounting
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->onDelete('set null');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_expenses');
    }
};
