<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->foreignId('employee_id')->nullable()->constrained('employees')->onDelete('set null');
            
            // License Information
            $table->string('license_number');
            $table->date('license_expiry')->nullable();
            $table->enum('license_type', ['light', 'heavy', 'both'])->default('light')->comment('Light = cars/bikes, Heavy = buses/trucks');
            $table->json('license_categories')->nullable()->comment('Specific categories like A, B, C, D, E');
            
            // Contact (if not linked to employee)
            $table->string('name')->nullable()->comment('Used only if not linked to employee');
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            
            // Emergency Contact
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            
            // Status
            $table->enum('status', ['available', 'on_duty', 'on_leave', 'inactive'])->default('available');
            
            $table->text('notes')->nullable();
            $table->timestamps();
            
            // Unique license number per company
            $table->unique(['company_id', 'license_number']);
        });
        
        // Add foreign key constraint for assigned_driver_id in vehicles table
        Schema::table('vehicles', function (Blueprint $table) {
            $table->foreign('assigned_driver_id')->references('id')->on('drivers')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropForeign(['assigned_driver_id']);
        });
        
        Schema::dropIfExists('drivers');
    }
};
