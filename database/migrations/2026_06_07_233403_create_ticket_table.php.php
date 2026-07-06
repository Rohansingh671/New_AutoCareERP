<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            
            // Ticket Information
            $table->string('ticket_number')->unique();
            $table->date('ticket_date');
            $table->string('register_number')->nullable();
            $table->string('year', 10)->nullable();
            $table->dateTime('datetime_in')->nullable();
            $table->dateTime('datetime_out')->nullable();
            
            // Vehicle Details
            $table->string('millage')->nullable();
            $table->string('vehicle_brand')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('vehicle_colour')->nullable();
            $table->string('engine_number')->nullable();
            $table->string('vin_number')->nullable();
            
            // Customer Details
            $table->string('customer_name')->nullable();
            $table->string('contact_number')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('customer_vat')->nullable();
            
            // Fuel/Battery
            $table->enum('fuel_battery_type', ['Fuel', 'Battery'])->default('Fuel');
            $table->integer('power_value')->default(50);
            
            // Purpose (JSON for multiple selection)
            $table->json('purpose')->nullable();
            
            // Service Details
            $table->text('reported_defects')->nullable();
            $table->text('completed_actions')->nullable();
            $table->text('pending_defects')->nullable();
            $table->text('inspection_report')->nullable();
            
            // Staff Information
            $table->string('technician_name')->nullable();
            $table->string('supervisor')->nullable();
            
            // Privacy Information
            $table->string('contact_person')->nullable();
            $table->string('person_contact_number')->nullable();
            
            // Status
            $table->enum('ticket_status', ['Not Opened', 'Opened', 'Closed'])->default('Not Opened');
            $table->boolean('is_active')->default(true);
            
            // Additional Fields
            $table->text('notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes for performance
            $table->index('ticket_number');
            $table->index('register_number');
            $table->index('ticket_date');
            $table->index('ticket_status');
            $table->index('customer_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};