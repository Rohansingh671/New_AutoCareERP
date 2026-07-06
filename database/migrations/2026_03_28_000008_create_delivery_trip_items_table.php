<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_trip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('delivery_trips')->onDelete('cascade');
            
            // Polymorphic link to bills or delivery challans
            $table->foreignId('bill_id')->nullable()->constrained('bills')->onDelete('set null');
            $table->foreignId('delivery_challan_id')->nullable()->constrained('delivery_challans')->onDelete('set null');
            
            // Customer Info
            $table->string('customer_name');
            $table->string('customer_phone')->nullable();
            $table->text('delivery_address');
            
            // Delivery sequence/order
            $table->integer('delivery_order')->default(1);
            
            // Delivery Status
            $table->enum('status', ['pending', 'in_transit', 'delivered', 'failed', 'rescheduled'])->default('pending');
            $table->datetime('delivery_time')->nullable();
            
            // Proof of Delivery
            $table->string('recipient_name')->nullable()->comment('Person who received');
            $table->string('recipient_contact')->nullable();
            $table->text('delivery_notes')->nullable();
            
            // Failure reason if not delivered
            $table->text('failure_reason')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_trip_items');
    }
};
