<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('ticket_id')->nullable()->constrained()->onDelete('set null');
            
            // Bill Information
            $table->string('bill_number')->unique();
            $table->date('bill_date');
            $table->date('due_date')->nullable();
            
            // Customer Information
            $table->string('customer_name');
            $table->string('contact_number')->nullable();
            $table->text('customer_address')->nullable();
            $table->string('customer_tax_number')->nullable();
            
            // Vehicle Information
            $table->string('register_number')->nullable();
            $table->string('vehicle_brand')->nullable();
            $table->string('vehicle_model')->nullable();
            $table->string('engine_number')->nullable();
            $table->string('vin_number')->nullable();
            $table->string('fuel_battery_type')->nullable();
            
            // Financial
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(13);
            $table->decimal('total_amount', 15, 2)->default(0);
            
            // Payment
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->decimal('paid_amount', 15, 2)->default(0);
            
            // Payment Methods (up to 3)
            $table->string('payment_method_1')->nullable();
            $table->decimal('payment_amount_1', 15, 2)->nullable();
            $table->string('payment_method_2')->nullable();
            $table->decimal('payment_amount_2', 15, 2)->nullable();
            $table->string('payment_method_3')->nullable();
            $table->decimal('payment_amount_3', 15, 2)->nullable();
            
            // Status
            $table->enum('status', ['active', 'cancelled'])->default('active');
            $table->string('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            // Notes
            $table->text('notes')->nullable();
            
            // Print & Lock
            $table->integer('print_count')->default(0);
            $table->boolean('is_locked')->default(false);
            $table->timestamp('locked_at')->nullable();
            
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('bill_number');
            $table->index('customer_name');
            $table->index('bill_date');
            $table->index('payment_status');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};